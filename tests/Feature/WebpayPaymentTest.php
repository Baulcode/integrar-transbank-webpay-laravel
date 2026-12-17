<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\PaymentTransaction;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Mockery;
use Transbank\Webpay\WebpayPlus\Exceptions\TransactionCommitException;
use Transbank\Webpay\WebpayPlus\Exceptions\TransactionCreateException;

class WebpayPaymentTest extends WebpayTestCase
{
    // ─── Inicio de la transacción y redirección ─────────────────────────

    public function test_inicia_la_transaccion_y_redirige_a_webpay(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user, 12990, 2);
        $token = $this->token();

        $this->mockTransaction()->shouldReceive('create')->once()
            ->withArgs(function ($buyOrder, $sessionId, $amount, $returnUrl) {
                return preg_match('/^ORD\d{6}T[A-Z0-9]{6}$/', $buyOrder)
                    && strlen($buyOrder) <= 26
                    && strlen($sessionId) <= 61
                    && $amount === 25980                       // total de la BD
                    && $returnUrl === route('webpay.return');
            })
            ->andReturn($this->createResponse($token));

        $this->actingAs($user)->post(route('webpay.pay', $order))
            ->assertOk()
            ->assertSee('action="'.self::URL_WEBPAY.'"', false)       // formulario hacia Webpay
            ->assertSee('name="token_ws" value="'.$token.'"', false); // con el token_ws

        $tx = PaymentTransaction::firstOrFail();
        $this->assertSame($token, $tx->token);
        $this->assertSame(25980, $tx->amount);
        $this->assertSame(PaymentStatus::Pendiente, $tx->status);
    }

    public function test_el_monto_no_se_puede_manipular_desde_el_navegador(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user, 59990);

        $this->mockTransaction()->shouldReceive('create')->once()
            ->withArgs(fn ($b, $s, $amount) => $amount === 59990)
            ->andReturn($this->createResponse($this->token()));

        $this->actingAs($user)->post(route('webpay.pay', $order), ['amount' => 10])->assertOk();
    }

    public function test_un_doble_clic_reutiliza_la_misma_transaccion(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);
        $token = $this->token();

        $this->mockTransaction()->shouldReceive('create')->once()->andReturn($this->createResponse($token));

        $this->actingAs($user)->post(route('webpay.pay', $order))->assertOk();
        $this->actingAs($user)->post(route('webpay.pay', $order))->assertOk()->assertSee($token);

        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_no_se_puede_pagar_una_orden_ya_pagada(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);
        $order->update(['status' => PaymentStatus::Pagado]);

        $this->mockTransaction()->shouldNotReceive('create');

        $this->actingAs($user)->post(route('webpay.pay', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error', 'Esta orden ya está pagada.');
    }

    public function test_un_usuario_no_puede_pagar_la_orden_de_otro(): void
    {
        $order = $this->ordenPara($this->cliente());

        $this->mockTransaction()->shouldNotReceive('create');

        $this->actingAs($this->cliente())->post(route('webpay.pay', $order))->assertForbidden();
    }

    public function test_un_invitado_no_puede_iniciar_un_pago(): void
    {
        $order = $this->ordenPara($this->cliente());

        $this->post(route('webpay.pay', $order))->assertRedirect('/login');
    }

    public function test_error_de_transbank_al_crear_la_transaccion(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);

        $this->mockTransaction()->shouldReceive('create')->once()
            ->andThrow(new TransactionCreateException('Could not obtain a response from Transbank API: Unauthorized (HTTP code 401)', 'Not Authorized', 401));

        $this->actingAs($user)->post(route('webpay.pay', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Error, PaymentTransaction::firstOrFail()->status);
        $this->assertSame(PaymentStatus::Error, $order->fresh()->status);
    }

    public function test_sin_conexion_con_transbank_al_crear(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);

        $this->mockTransaction()->shouldReceive('create')->once()
            ->andThrow(new ConnectException('Connection timed out', new Psr7Request('POST', self::URL_WEBPAY)));

        $this->actingAs($user)->post(route('webpay.pay', $order))->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Error, $order->fresh()->status);
    }

    // ─── Retorno desde Webpay y confirmación ─────────────────────────────

    public function test_pago_aprobado(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldReceive('commit')->once()->with($tx->token)->andReturn($this->commitResponse($tx));

        // El retorno llega por GET (o POST) desde el navegador, sin sesión del usuario.
        $this->get(route('webpay.return', ['token_ws' => $tx->token]))
            ->assertRedirect(route('orders.show', ['order' => $order->id, 'pago' => $tx->id]));

        $tx->refresh();
        $this->assertSame(PaymentStatus::Pagado, $tx->status);
        $this->assertSame('1213', $tx->authorization_code);
        $this->assertSame(0, $tx->response_code);
        $this->assertSame('VN', $tx->payment_type_code);
        $this->assertSame('6623', $tx->card_last_digits);
        $this->assertNotNull($tx->confirmed_at);
        $this->assertSame(PaymentStatus::Pagado, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);

        // El dueño ve el resultado de la confirmación
        $this->actingAs($user)->get(route('orders.show', ['order' => $order->id, 'pago' => $tx->id]))
            ->assertOk()->assertSee('¡Pago aprobado!')->assertSee('1213');
    }

    public function test_el_retorno_tambien_funciona_por_post_sin_token_csrf(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldReceive('commit')->once()->andReturn($this->commitResponse($tx));

        $this->post(route('webpay.return'), ['token_ws' => $tx->token])->assertRedirect();
        $this->assertSame(PaymentStatus::Pagado, $tx->fresh()->status);
    }

    public function test_pago_rechazado(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldReceive('commit')->once()
            ->andReturn($this->commitResponse($tx, ['status' => 'FAILED', 'response_code' => -1, 'authorization_code' => '000000']));

        $this->get(route('webpay.return', ['token_ws' => $tx->token]))->assertRedirect();

        $this->assertSame(PaymentStatus::Rechazado, $tx->fresh()->status);
        $this->assertSame(-1, $tx->fresh()->response_code);
        $this->assertSame(PaymentStatus::Rechazado, $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_una_orden_rechazada_se_puede_reintentar(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);
        $order->update(['status' => PaymentStatus::Rechazado]);

        $this->mockTransaction()->shouldReceive('create')->once()->andReturn($this->createResponse($this->token()));

        $this->actingAs($user)->post(route('webpay.pay', $order))->assertOk();
        $this->assertSame(PaymentStatus::Pendiente, $order->fresh()->status);
    }

    public function test_retorno_duplicado_no_confirma_dos_veces(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        // commit() se llama UNA sola vez aunque el retorno llegue dos veces (recarga, doble envío…)
        $this->mockTransaction()->shouldReceive('commit')->once()->andReturn($this->commitResponse($tx));

        $this->get(route('webpay.return', ['token_ws' => $tx->token]))->assertRedirect();
        $this->get(route('webpay.return', ['token_ws' => $tx->token]))
            ->assertRedirect(route('orders.show', ['order' => $order->id, 'pago' => $tx->id]));

        $this->assertSame(PaymentStatus::Pagado, $tx->fresh()->status);
    }

    public function test_un_intento_reemplazado_no_se_confirma(): void
    {
        $user = $this->cliente();
        $order = $this->ordenPara($user);
        $viejo = $this->transaccionIniciada($order);
        $viejo->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $mock = $this->mockTransaction();
        $mock->shouldReceive('create')->once()->andReturn($this->createResponse($this->token()));
        $mock->shouldNotReceive('commit');

        // Nuevo intento: el anterior queda anulado y su token ya no se confirma.
        $this->actingAs($user)->post(route('webpay.pay', $order))->assertOk();
        $this->get(route('webpay.return', ['token_ws' => $viejo->token]))->assertRedirect();

        $this->assertSame(PaymentStatus::Anulado, $viejo->fresh()->status);
    }

    public function test_token_con_formato_invalido(): void
    {
        $this->mockTransaction()->shouldNotReceive('commit');

        $this->get(route('webpay.return', ['token_ws' => "x' OR 1=1 --"]))
            ->assertStatus(400)->assertSee('El token de la transacción no es válido.');
    }

    public function test_token_desconocido(): void
    {
        $this->mockTransaction()->shouldNotReceive('commit');

        $this->get(route('webpay.return', ['token_ws' => $this->token()]))
            ->assertStatus(400)->assertSee('No encontramos la transacción');
    }

    public function test_retorno_sin_parametros(): void
    {
        $this->get(route('webpay.return'))->assertStatus(400);
    }

    public function test_respuesta_que_no_coincide_con_la_orden(): void
    {
        $order = $this->ordenPara($this->cliente(), 24990);
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldReceive('commit')->once()
            ->andReturn($this->commitResponse($tx, ['amount' => 100]));

        $this->get(route('webpay.return', ['token_ws' => $tx->token]))->assertRedirect();

        $this->assertSame(PaymentStatus::Error, $tx->fresh()->status);
        $this->assertSame(PaymentStatus::Error, $order->fresh()->status);
    }

    public function test_pago_anulado_por_el_usuario(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldNotReceive('commit');

        $this->post(route('webpay.return'), [
            'TBK_TOKEN' => $tx->token, 'TBK_ORDEN_COMPRA' => $tx->buy_order, 'TBK_ID_SESION' => $tx->session_id,
        ])->assertRedirect();

        $this->assertSame(PaymentStatus::Anulado, $tx->fresh()->status);
        $this->assertSame(PaymentStatus::Anulado, $order->fresh()->status);
    }

    public function test_tiempo_agotado_en_webpay(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldNotReceive('commit');

        $this->post(route('webpay.return'), ['TBK_ORDEN_COMPRA' => $tx->buy_order, 'TBK_ID_SESION' => $tx->session_id])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Anulado, $tx->fresh()->status);
        $this->assertStringContainsString('tiempo', $tx->fresh()->error_message);
    }

    public function test_error_en_el_formulario_de_pago(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldNotReceive('commit');

        $this->post(route('webpay.return'), [
            'token_ws' => $tx->token, 'TBK_TOKEN' => $tx->token,
            'TBK_ORDEN_COMPRA' => $tx->buy_order, 'TBK_ID_SESION' => $tx->session_id,
        ])->assertRedirect();

        $this->assertSame(PaymentStatus::Error, $tx->fresh()->status);
    }

    public function test_transbank_rechaza_el_commit(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldReceive('commit')->once()
            ->andThrow(new TransactionCommitException('Could not obtain a response from Transbank API: Unprocessable Entity (HTTP code 422)', 'Invalid status 0 for transaction while authorizing', 422));

        $this->get(route('webpay.return', ['token_ws' => $tx->token]))->assertRedirect();

        $this->assertSame(PaymentStatus::Error, $tx->fresh()->status);
    }

    public function test_sin_respuesta_al_confirmar_se_consulta_el_estado(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $mock = $this->mockTransaction();
        $mock->shouldReceive('commit')->once()
            ->andThrow(new ConnectException('Operation timed out', new Psr7Request('PUT', self::URL_WEBPAY)));
        // El pago sí se confirmó en Transbank: status() lo informa y la orden queda pagada.
        $mock->shouldReceive('status')->once()->with($tx->token)->andReturn($this->commitResponse($tx));

        $this->get(route('webpay.return', ['token_ws' => $tx->token]))->assertRedirect();

        $this->assertSame(PaymentStatus::Pagado, $tx->fresh()->status);
    }

    public function test_sin_respuesta_de_commit_ni_de_status(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $timeout = new ConnectException('Operation timed out', new Psr7Request('PUT', self::URL_WEBPAY));
        $mock = $this->mockTransaction();
        $mock->shouldReceive('commit')->once()->andThrow($timeout);
        $mock->shouldReceive('status')->once()->andThrow($timeout);

        $this->get(route('webpay.return', ['token_ws' => $tx->token]))->assertRedirect();

        $this->assertSame(PaymentStatus::Error, $tx->fresh()->status);
        $this->assertNotNull($tx->fresh()->commit_started_at);
    }

    public function test_el_resultado_de_otro_usuario_no_se_muestra(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->actingAs($this->cliente())
            ->get(route('orders.show', ['order' => $order->id, 'pago' => $tx->id]))
            ->assertForbidden();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
