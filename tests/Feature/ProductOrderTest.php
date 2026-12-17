<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;

class ProductOrderTest extends WebpayTestCase
{
    public function test_lista_los_productos_con_precio_en_clp(): void
    {
        Product::factory()->create(['name' => 'Curso Laravel', 'price' => 24990]);
        Product::factory()->create(['name' => 'Producto oculto', 'active' => false]);

        $this->get('/')->assertOk()->assertSee('Curso Laravel')->assertSee('$24.990')->assertDontSee('Producto oculto');
    }

    public function test_muestra_el_detalle_de_un_producto(): void
    {
        $product = Product::factory()->create(['price' => 7990]);

        $this->get(route('products.show', $product))->assertOk()->assertSee($product->name)->assertSee('$7.990');
    }

    public function test_crea_la_orden_con_el_precio_de_la_base_de_datos(): void
    {
        $user = $this->cliente();
        $product = Product::factory()->create(['price' => 12990]);

        // Aunque el navegador envíe un precio o total manipulado, se ignora.
        $this->actingAs($user)
            ->post(route('orders.store', $product), ['quantity' => 2, 'price' => 1, 'total' => 1])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(25980, $order->total);
        $this->assertSame('pendiente', $order->status->value);
        $this->assertSame(sprintf('ORD-%06d', $order->id), $order->code);
        $this->assertSame(12990, $order->items->first()->unit_price);
    }

    public function test_valida_la_cantidad(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->cliente())->post(route('orders.store', $product), ['quantity' => 50])
            ->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_un_invitado_no_puede_comprar(): void
    {
        $product = Product::factory()->create();

        $this->post(route('orders.store', $product), ['quantity' => 1])->assertRedirect('/login');
    }

    public function test_un_usuario_no_ve_la_orden_de_otro(): void
    {
        $order = $this->ordenPara($this->cliente());

        $this->actingAs($this->cliente())->get(route('orders.show', $order))->assertForbidden();
    }
}
