<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

class AdminPanelTest extends WebpayTestCase
{
    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_un_cliente_no_entra_al_panel(): void
    {
        $user = $this->cliente();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.transactions.index'))->assertForbidden();
    }

    public function test_un_invitado_es_enviado_al_login(): void
    {
        $this->get(route('admin.transactions.index'))->assertRedirect('/login');
    }

    public function test_el_panel_muestra_las_transacciones_del_seeder(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@ejemplo.cl')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Panel de pagos Webpay Plus')->assertSee('Pagado')->assertSee('Rechazado');
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee('ORD-000001');
    }

    public function test_filtra_transacciones_por_estado(): void
    {
        $order = $this->ordenPara($this->cliente());
        $aprobada = $this->transaccionIniciada($order);
        $aprobada->update(['status' => PaymentStatus::Pagado]);
        $rechazada = $order->transactions()->create([
            'buy_order' => 'ORD999999TRECHZ', 'session_id' => 'S1', 'amount' => 100, 'status' => PaymentStatus::Rechazado,
        ]);

        $this->actingAs($this->admin())->get(route('admin.transactions.index', ['status' => 'rechazado']))
            ->assertOk()->assertSee($rechazada->buy_order)->assertDontSee($aprobada->buy_order);
    }

    public function test_rechaza_un_filtro_de_estado_invalido(): void
    {
        $this->actingAs($this->admin())->get(route('admin.transactions.index', ['status' => 'hackeado']))
            ->assertSessionHasErrors('status');
    }

    public function test_detalle_de_una_transaccion_sin_mostrar_el_token_completo(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->actingAs($this->admin())->get(route('admin.transactions.show', $tx))
            ->assertOk()->assertSee($tx->buy_order)->assertSee($tx->maskedToken())->assertDontSee($tx->token);
    }

    public function test_el_admin_concilia_un_pago_que_quedo_con_error(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);
        $tx->update(['status' => PaymentStatus::Error, 'commit_started_at' => now()]);
        $order->update(['status' => PaymentStatus::Error]);

        $this->mockTransaction()->shouldReceive('status')->once()->with($tx->token)->andReturn($this->commitResponse($tx));

        $this->actingAs($this->admin())->from(route('admin.transactions.show', $tx))
            ->post(route('admin.transactions.refresh', $tx))
            ->assertRedirect(route('admin.transactions.show', $tx))
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Pagado, $tx->fresh()->status);
        $this->assertSame(PaymentStatus::Pagado, $order->fresh()->status);
    }

    public function test_un_cliente_no_puede_consultar_el_estado(): void
    {
        $order = $this->ordenPara($this->cliente());
        $tx = $this->transaccionIniciada($order);

        $this->mockTransaction()->shouldNotReceive('status');

        $this->actingAs($this->cliente())->post(route('admin.transactions.refresh', $tx))->assertForbidden();
    }
}
