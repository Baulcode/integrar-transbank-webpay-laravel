<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->with('items')->latest('id')->paginate(10);

        return view('orders.index', compact('orders'));
    }

    /**
     * Crea la orden ANTES de ir a Webpay. El precio sale de la base de datos:
     * aunque el navegador envíe un precio o un total, se ignora.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->active, 404);

        $datos = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $order = DB::transaction(function () use ($request, $product, $datos) {
            $subtotal = $product->price * $datos['quantity'];

            $order = $request->user()->orders()->create([
                'status' => PaymentStatus::Pendiente,
                'total' => $subtotal,
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => $datos['quantity'],
                'subtotal' => $subtotal,
            ]);

            return $order;
        });

        return redirect()->route('orders.show', $order)
            ->with('success', "Orden {$order->code} creada. Revisa el detalle y paga con Webpay.");
    }

    public function show(Order $order): View
    {
        Gate::authorize('view-order', $order);

        $order->load(['items', 'transactions' => fn ($q) => $q->latest('id')]);

        return view('orders.show', compact('order'));
    }
}
