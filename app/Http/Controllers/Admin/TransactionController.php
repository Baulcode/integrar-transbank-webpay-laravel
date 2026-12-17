<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Exceptions\WebpayException;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Services\WebpayPlusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $transactions = PaymentTransaction::with('order.user')
            ->when($filtros['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filtros['desde'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filtros['hasta'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.transactions.index', ['transactions' => $transactions, 'estados' => PaymentStatus::cases()]);
    }

    public function show(PaymentTransaction $transaction): View
    {
        $transaction->load('order.user', 'order.items');

        return view('admin.transactions.show', ['tx' => $transaction]);
    }

    /** Consulta el estado en Transbank (status) y concilia si el intento quedó con error. */
    public function refresh(PaymentTransaction $transaction, WebpayPlusService $webpay): RedirectResponse
    {
        try {
            $r = $webpay->refreshStatus($transaction);
        } catch (WebpayException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', sprintf(
            'Transbank responde: status %s, response_code %s, monto %s.',
            $r->getStatus() ?? '—', $r->getResponseCode() ?? '—', clp($r->getAmount())
        ));
    }
}
