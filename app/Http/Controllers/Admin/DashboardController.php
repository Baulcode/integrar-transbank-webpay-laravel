<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $porEstado = PaymentTransaction::selectRaw('status, count(*) as total, sum(amount) as monto')
            ->groupBy('status')->get()->keyBy(fn ($r) => $r->status->value);

        return view('admin.dashboard', [
            'estados' => PaymentStatus::cases(),
            'porEstado' => $porEstado,
            'ordenes' => Order::count(),
            'recaudado' => (int) Order::where('status', PaymentStatus::Pagado)->sum('total'),
            'ultimas' => PaymentTransaction::with('order.user')->latest('id')->limit(8)->get(),
        ]);
    }
}
