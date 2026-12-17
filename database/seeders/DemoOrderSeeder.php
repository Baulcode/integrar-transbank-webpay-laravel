<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Órdenes y transacciones de DEMOSTRACIÓN para ver el panel con datos.
 * Se marcan con is_demo = true y no tienen token: no son pagos reales ni existen en Transbank.
 */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $camila = User::where('email', 'camila@ejemplo.cl')->firstOrFail();
        $diego = User::where('email', 'diego@ejemplo.cl')->firstOrFail();
        $p = Product::pluck('id', 'slug');

        $casos = [
            // usuario, producto, cantidad, días atrás, estado final, datos de la respuesta simulada
            [$camila, 'curso-laravel-desde-cero', 1, 6, PaymentStatus::Pagado, ['tbk_status' => 'AUTHORIZED', 'response_code' => 0, 'payment_type_code' => 'VD', 'installments_number' => 0, 'card_last_digits' => '7763']],
            [$diego, 'licencia-anual-de-soporte', 1, 5, PaymentStatus::Pagado, ['tbk_status' => 'AUTHORIZED', 'response_code' => 0, 'payment_type_code' => 'VC', 'installments_number' => 3, 'card_last_digits' => '6623']],
            [$camila, 'e-book-apis-rest-con-php', 2, 4, PaymentStatus::Rechazado, ['tbk_status' => 'FAILED', 'response_code' => -1, 'payment_type_code' => 'VN', 'installments_number' => 0, 'card_last_digits' => '0568', 'error_message' => 'Pago rechazado por el emisor (código -1).']],
            [$diego, 'hosting-de-pruebas-3-meses', 1, 3, PaymentStatus::Anulado, ['error_message' => 'Pago anulado por el usuario en el formulario de Webpay.']],
            [$camila, 'revision-de-codigo-1-hora', 1, 2, PaymentStatus::Error, ['error_message' => 'Sin respuesta de Transbank al confirmar. Revisa el estado desde el panel.']],
            [$diego, 'plantilla-de-tienda-blade', 1, 1, PaymentStatus::Pendiente, null], // orden sin intento de pago
        ];

        foreach ($casos as [$user, $slug, $cantidad, $dias, $estado, $respuesta]) {
            $product = Product::find($p[$slug]);
            $fecha = now()->subDays($dias)->setTime(10 + $dias, 15);
            $total = $product->price * $cantidad;

            $order = $user->orders()->create(['status' => $estado, 'total' => $total]);
            $order->forceFill(['created_at' => $fecha, 'updated_at' => $fecha,
                'paid_at' => $estado === PaymentStatus::Pagado ? $fecha->copy()->addMinutes(2) : null])->saveQuietly();
            $order->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name,
                'unit_price' => $product->price, 'quantity' => $cantidad, 'subtotal' => $total,
            ]);

            if ($respuesta === null) {
                continue;
            }

            $tx = $order->transactions()->create(array_merge([
                'buy_order' => sprintf('ORD%06dT%s', $order->id, 'DEMO'.Str::upper(Str::random(2))),
                'session_id' => 'S'.Str::random(40),
                'amount' => $total,
                'status' => $estado,
                'authorization_code' => $estado === PaymentStatus::Pagado ? 'DEMO' : null,
                'is_demo' => true,
                'confirmed_at' => $fecha->copy()->addMinutes(2),
                'commit_started_at' => $fecha->copy()->addMinutes(2),
            ], $respuesta));
            $tx->forceFill(['created_at' => $fecha, 'updated_at' => $fecha])->saveQuietly();
        }
    }
}
