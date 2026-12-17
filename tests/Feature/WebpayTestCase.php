<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;
use Transbank\Webpay\WebpayPlus\Responses\TransactionCommitResponse;
use Transbank\Webpay\WebpayPlus\Responses\TransactionCreateResponse;
use Transbank\Webpay\WebpayPlus\Transaction;

/**
 * Base de las pruebas: el cliente Transaction del SDK se sustituye por un mock,
 * así que nunca se llama a Transbank ni se necesitan credenciales.
 */
abstract class WebpayTestCase extends TestCase
{
    use RefreshDatabase;

    protected const URL_WEBPAY = 'https://webpay3gint.transbank.cl/webpayserver/initTransaction';

    protected function mockTransaction(): MockInterface
    {
        return $this->mock(Transaction::class);
    }

    protected function cliente(): User
    {
        return User::factory()->create(['is_admin' => false]);
    }

    protected function ordenPara(User $user, int $precio = 24990, int $cantidad = 1): Order
    {
        $product = Product::factory()->create(['price' => $precio]);
        $order = $user->orders()->create(['status' => PaymentStatus::Pendiente, 'total' => $precio * $cantidad]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => $precio, 'quantity' => $cantidad, 'subtotal' => $precio * $cantidad,
        ]);

        return $order;
    }

    protected function token(): string
    {
        return bin2hex(random_bytes(32)); // 64 caracteres hexadecimales, como los de Webpay
    }

    protected function createResponse(string $token): TransactionCreateResponse
    {
        return new TransactionCreateResponse(['token' => $token, 'url' => self::URL_WEBPAY]);
    }

    /** Transacción ya creada en «Transbank» (pendiente, con token), lista para el retorno. */
    protected function transaccionIniciada(Order $order): PaymentTransaction
    {
        return $order->transactions()->create([
            'buy_order' => sprintf('ORD%06dTABC123', $order->id),
            'session_id' => 'S'.str_repeat('x', 40),
            'amount' => $order->total,
            'token' => $this->token(),
            'payment_url' => self::URL_WEBPAY,
            'status' => PaymentStatus::Pendiente,
        ]);
    }

    /** Respuesta de commit() con la forma real de la API de Webpay Plus v1.2. */
    protected function commitResponse(PaymentTransaction $tx, array $cambios = []): TransactionCommitResponse
    {
        return new TransactionCommitResponse(array_merge([
            'vci' => 'TSY',
            'amount' => $tx->amount,
            'status' => 'AUTHORIZED',
            'buy_order' => $tx->buy_order,
            'session_id' => $tx->session_id,
            'card_detail' => ['card_number' => '6623'],
            'accounting_date' => '1217',
            'transaction_date' => '2026-12-17T15:20:41.582Z',
            'authorization_code' => '1213',
            'payment_type_code' => 'VN',
            'response_code' => 0,
            'installments_number' => 0,
        ], $cambios));
    }
}
