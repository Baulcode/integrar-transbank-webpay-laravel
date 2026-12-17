<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'q' => ['nullable', 'string', 'max:50'],
        ]);

        $orders = Order::with('user')->withCount('transactions')
            ->when($filtros['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$t}%")
                ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$t}%"))))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.orders.index', ['orders' => $orders, 'estados' => PaymentStatus::cases()]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items', 'transactions' => fn ($q) => $q->latest('id')]);

        return view('admin.orders.show', compact('order'));
    }
}
