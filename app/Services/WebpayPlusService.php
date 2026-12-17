<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Exceptions\WebpayException;
use App\Models\Order;
use App\Models\PaymentTransaction;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Transbank\Utils\TransactionStatusEnum;
use Transbank\Webpay\Exceptions\WebpayRequestException;
use Transbank\Webpay\WebpayPlus\Exceptions\TransactionCommitException;
use Transbank\Webpay\WebpayPlus\Exceptions\TransactionCreateException;
use Transbank\Webpay\WebpayPlus\Exceptions\TransactionStatusException;
use Transbank\Webpay\WebpayPlus\Responses\TransactionStatusResponse;
use Transbank\Webpay\WebpayPlus\Transaction;

/**
 * Flujo completo de Webpay Plus con el SDK oficial de Transbank:
 * crear la transacción, recibir el retorno, confirmarla (commit) y actualizar la orden.
 */
class WebpayPlusService
{
    /** Los tokens de Webpay Plus son cadenas hexadecimales de 64 caracteres. */
    private const TOKEN_PATTERN = '/^[0-9a-f]{64}$/i';

    public function __construct(private readonly Transaction $transaction) {}

    /**
     * Pasos 2 a 5: genera la orden de compra única, envía el monto (leído de la BD)
     * y guarda el token y la URL de pago que devuelve Transbank.
     */
    public function start(Order $order, string $returnUrl): PaymentTransaction
    {
        try {
            // Un bloqueo por orden: dos clics simultáneos no crean dos transacciones.
            return Cache::lock('webpay:orden:'.$order->id, 30)
                ->block(10, fn () => $this->createTransaction($order->fresh(), $returnUrl));
        } catch (LockTimeoutException) {
            throw new WebpayException('Ya estamos procesando un pago para esta orden. Espera unos segundos.');
        }
    }

    private function createTransaction(Order $order, string $returnUrl): PaymentTransaction
    {
        if (! $order->isPayable()) {
            throw new WebpayException('Esta orden ya está pagada.');
        }

        // Doble clic o recarga: se reutiliza la transacción recién creada en vez de abrir otra.
        $reciente = $order->transactions()
            ->where('status', PaymentStatus::Pendiente)
            ->whereNull('commit_started_at')
            ->whereNotNull('token')
            ->where('created_at', '>=', now()->subSeconds(config('transbank.reuse_window')))
            ->latest('id')
            ->first();
        if ($reciente) {
            return $reciente;
        }

        // Los intentos anteriores sin terminar quedan anulados: si alguien volviera a
        // usar su token, no se confirmaría (y así no se cobra dos veces la misma orden).
        $order->transactions()
            ->where('status', PaymentStatus::Pendiente)
            ->whereNull('commit_started_at')
            ->update([
                'status' => PaymentStatus::Anulado,
                'error_message' => 'Reemplazada por un nuevo intento de pago.',
            ]);

        $tx = $order->transactions()->create([
            'buy_order' => $this->newBuyOrder($order),
            'session_id' => 'S'.Str::random(40),
            'amount' => $order->total,          // siempre el total guardado, nunca un dato del navegador
            'status' => PaymentStatus::Pendiente,
        ]);

        try {
            $response = $this->transaction->create($tx->buy_order, $tx->session_id, $tx->amount, $returnUrl);
        } catch (TransactionCreateException $e) {
            $this->fail($tx, 'Transbank rechazó la creación de la transacción.', $e);
            throw new WebpayException('No pudimos iniciar el pago con Webpay. Inténtalo de nuevo en unos minutos.');
        } catch (GuzzleException $e) {
            $this->fail($tx, 'Sin conexión con Transbank al crear la transacción.', $e);
            throw new WebpayException('No hay conexión con Webpay en este momento. Inténtalo de nuevo en unos minutos.');
        }

        $token = (string) $response->getToken();
        $url = (string) $response->getUrl();
        if (! preg_match(self::TOKEN_PATTERN, $token) || ! str_starts_with($url, 'https://')) {
            $this->fail($tx, 'Respuesta de create() sin token o URL válidos.');
            throw new WebpayException('Webpay devolvió una respuesta inesperada. Inténtalo de nuevo.');
        }

        DB::transaction(function () use ($tx, $order, $token, $url) {
            $tx->update(['token' => $token, 'payment_url' => $url]);
            $order->update(['status' => PaymentStatus::Pendiente]);
        });

        $this->log('info', 'Transacción creada', $tx);

        return $tx;
    }

    /**
     * Pasos 7 a 10: interpreta el retorno de Webpay según los parámetros recibidos.
     *
     * - token_ws ............................ flujo normal: se confirma con commit()
     * - token_ws + TBK_TOKEN ................ error en el formulario de pago: no se confirma
     * - TBK_TOKEN ........................... el usuario abortó el pago
     * - TBK_ORDEN_COMPRA + TBK_ID_SESION .... se agotó el tiempo en el formulario
     */
    public function handleReturn(Request $request): PaymentTransaction
    {
        $tokenWs = $request->input('token_ws');
        $tbkToken = $request->input('TBK_TOKEN');

        if ($tokenWs !== null && $tbkToken === null) {
            return $this->commit($this->findByToken($tokenWs));
        }

        if ($tokenWs !== null && $tbkToken !== null) {
            return $this->close($this->findByToken($tokenWs), PaymentStatus::Error,
                'Error en el formulario de pago de Webpay: la transacción no se confirmó.');
        }

        if ($tbkToken !== null) {
            return $this->close($this->findByToken($tbkToken), PaymentStatus::Anulado,
                'Pago anulado por el usuario en el formulario de Webpay.');
        }

        $buyOrder = $request->input('TBK_ORDEN_COMPRA');
        $sessionId = $request->input('TBK_ID_SESION');
        if (is_string($buyOrder) && is_string($sessionId)) {
            $tx = PaymentTransaction::where('buy_order', $buyOrder)->where('session_id', $sessionId)->first();
            if ($tx) {
                return $this->close($tx, PaymentStatus::Anulado,
                    'Se agotó el tiempo para pagar en el formulario de Webpay.');
            }
        }

        Log::channel('transbank')->warning('Retorno de Webpay con parámetros no válidos', [
            'ip' => $request->ip(),
            'params' => array_keys($request->except('_token')),
        ]);

        throw new WebpayException('La respuesta de Webpay no es válida.');
    }

    /** Confirma la transacción una sola vez, aunque el retorno llegue repetido. */
    public function commit(PaymentTransaction $tx): PaymentTransaction
    {
        // Reclamo atómico: solo una petición puede pasar de «sin confirmar» a «confirmando».
        $reclamada = PaymentTransaction::whereKey($tx->id)
            ->where('status', PaymentStatus::Pendiente)
            ->whereNull('commit_started_at')
            ->update(['commit_started_at' => now()]);

        if (! $reclamada) {
            $this->log('notice', 'Retorno duplicado o de un intento ya cerrado: no se vuelve a confirmar', $tx);

            return $tx->fresh();
        }

        try {
            $response = $this->transaction->commit($tx->token);
        } catch (TransactionCommitException $e) {
            // Transbank respondió con un error (token expirado, ya confirmado, etc.)
            return $this->fail($tx->fresh(), 'Transbank no confirmó la transacción.', $e);
        } catch (GuzzleException $e) {
            // Sin respuesta: el pago pudo confirmarse igualmente. Lo comprobamos con status().
            $this->log('warning', 'Sin respuesta de commit(), se consulta status()', $tx, $e);
            try {
                $response = $this->transaction->status($tx->token);
            } catch (TransactionStatusException|GuzzleException $e2) {
                return $this->fail($tx->fresh(),
                    'Sin respuesta de Transbank al confirmar. Revisa el estado desde el panel.', $e2);
            }
        }

        return $this->applyResponse($tx->fresh(), $response);
    }

    /**
     * Consulta el estado real en Transbank (status()). Si el intento quedó con error
     * por un corte de conexión, lo concilia con la respuesta.
     */
    public function refreshStatus(PaymentTransaction $tx): TransactionStatusResponse
    {
        if (! $tx->token) {
            throw new WebpayException('Esta transacción no tiene token de Transbank (no llegó a crearse o es de demostración).');
        }

        try {
            $response = $this->transaction->status($tx->token);
        } catch (TransactionStatusException $e) {
            throw new WebpayException('Transbank no devolvió el estado: '.($e->getTransbankErrorMessage() ?: $e->getMessage()));
        } catch (GuzzleException) {
            throw new WebpayException('No hay conexión con Transbank. Inténtalo más tarde.');
        }

        $conciliable = $tx->status === PaymentStatus::Error && $tx->commit_started_at !== null;
        if ($conciliable && $response->getStatus() !== 'INITIALIZED') {
            $this->applyResponse($tx, $response);
        }

        return $response;
    }

    /** Valida la respuesta de commit()/status() y actualiza la transacción y la orden. */
    private function applyResponse(PaymentTransaction $tx, TransactionStatusResponse $r): PaymentTransaction
    {
        // La respuesta debe corresponder a ESTA transacción: misma orden de compra, sesión y monto.
        if ($r->getBuyOrder() !== $tx->buy_order
            || $r->getSessionId() !== $tx->session_id
            || (int) $r->getAmount() !== $tx->amount) {
            $this->log('error', 'La respuesta de Transbank no coincide con la transacción', $tx, null, [
                'buy_order_recibida' => $r->getBuyOrder(),
                'monto_recibido' => $r->getAmount(),
            ]);

            return $this->finish($tx, PaymentStatus::Error, 'La respuesta de Transbank no coincide con la orden.');
        }

        $aprobada = $r->getResponseCode() === 0 && $r->getStatus() === TransactionStatusEnum::STATUS_AUTHORIZED;

        $tx->fill([
            'tbk_status' => $r->getStatus(),
            'response_code' => $r->getResponseCode(),
            'authorization_code' => $r->getAuthorizationCode(),
            'payment_type_code' => $r->getPaymentTypeCode(),
            'installments_number' => $r->getInstallmentsNumber(),
            'card_last_digits' => $r->getCardNumber() ? substr($r->getCardNumber(), -4) : null,
            'vci' => $r->getVci(),
            'accounting_date' => $r->getAccountingDate(),
            'transaction_date' => $r->getTransactionDate(),
        ]);

        return $this->finish($tx, $aprobada ? PaymentStatus::Pagado : PaymentStatus::Rechazado,
            $aprobada ? null : 'Pago rechazado por el emisor (código '.$r->getResponseCode().').');
    }

    /** Cierra un intento sin confirmarlo (anulado o error), solo si sigue pendiente. */
    private function close(PaymentTransaction $tx, PaymentStatus $status, string $motivo): PaymentTransaction
    {
        $cerrada = PaymentTransaction::whereKey($tx->id)
            ->where('status', PaymentStatus::Pendiente)
            ->whereNull('commit_started_at')
            ->update(['commit_started_at' => now()]);

        if (! $cerrada) {
            return $tx->fresh();
        }

        return $this->finish($tx->fresh(), $status, $motivo);
    }

    /** Guarda el estado final del intento y lo traslada a la orden. */
    private function finish(PaymentTransaction $tx, PaymentStatus $status, ?string $mensaje): PaymentTransaction
    {
        DB::transaction(function () use ($tx, $status, $mensaje) {
            $tx->fill([
                'status' => $status,
                'error_message' => $mensaje,
                'confirmed_at' => now(),
            ])->save();

            $order = Order::lockForUpdate()->find($tx->order_id);
            $esElUltimoIntento = (int) $order->transactions()->max('id') === $tx->id;

            // Una orden pagada no vuelve atrás; y un intento antiguo no pisa al más reciente.
            if ($order->status !== PaymentStatus::Pagado && ($esElUltimoIntento || $status === PaymentStatus::Pagado)) {
                $order->update([
                    'status' => $status,
                    'paid_at' => $status === PaymentStatus::Pagado ? now() : null,
                ]);
            }
        });

        $this->log($status === PaymentStatus::Pagado ? 'info' : 'warning', 'Transacción '.$status->value, $tx);

        return $tx;
    }

    private function fail(PaymentTransaction $tx, string $mensaje, ?\Throwable $e = null): PaymentTransaction
    {
        $this->log('error', $mensaje, $tx, $e);

        return $this->finish($tx, PaymentStatus::Error, $mensaje);
    }

    private function findByToken(mixed $token): PaymentTransaction
    {
        if (! is_string($token) || ! preg_match(self::TOKEN_PATTERN, $token)) {
            Log::channel('transbank')->warning('Token de Webpay con formato inválido');
            throw new WebpayException('El token de la transacción no es válido.');
        }

        $tx = PaymentTransaction::where('token', $token)->first();
        if (! $tx) {
            Log::channel('transbank')->warning('Token de Webpay desconocido', ['token' => substr($token, 0, 8).'…']);
            throw new WebpayException('No encontramos la transacción de este pago.');
        }

        return $tx;
    }

    /** Orden de compra única, alfanumérica y de menos de 26 caracteres: ORD000012T7KQ2ZD */
    private function newBuyOrder(Order $order): string
    {
        do {
            $buyOrder = sprintf('ORD%06dT%s', $order->id, Str::upper(Str::random(6)));
        } while (PaymentTransaction::where('buy_order', $buyOrder)->exists());

        return $buyOrder;
    }

    /** Registro de auditoría: nunca guarda la API Key ni el token completo. */
    private function log(string $nivel, string $mensaje, PaymentTransaction $tx, ?\Throwable $e = null, array $extra = []): void
    {
        $contexto = [
            'orden' => $tx->order_id,
            'buy_order' => $tx->buy_order,
            'monto' => $tx->amount,
            'estado' => $tx->status?->value,
            'response_code' => $tx->response_code,
            'token' => $tx->maskedToken(),
        ] + $extra;

        if ($e) {
            $contexto['error'] = class_basename($e).': '.$e->getMessage();
            if ($e instanceof WebpayRequestException) {
                $contexto['http'] = $e->getHttpCode();
                $contexto['transbank'] = $e->getTransbankErrorMessage();
            }
        }

        Log::channel('transbank')->{$nivel}($mensaje, $contexto);
    }
}
