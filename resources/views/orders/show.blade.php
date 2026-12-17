@extends('layouts.app')
@section('title', 'Orden '.$order->code)
@section('content')
@php
    // Resultado del retorno de Webpay (?pago={id}): solo si el intento es de ESTA orden.
    $resultado = request()->filled('pago') ? $order->transactions->firstWhere('id', (int) request('pago')) : null;
@endphp

@if ($resultado)
    @php
        $estilos = [
            'pagado' => ['success', 'bi-check-circle-fill', '¡Pago aprobado!'],
            'rechazado' => ['danger', 'bi-x-circle-fill', 'Pago rechazado'],
            'anulado' => ['secondary', 'bi-slash-circle', 'Pago anulado'],
            'error' => ['dark', 'bi-exclamation-triangle-fill', 'No pudimos confirmar el pago'],
            'pendiente' => ['warning', 'bi-hourglass-split', 'Pago en proceso'],
        ];
        [$color, $icono, $titulo] = $estilos[$resultado->status->value];
    @endphp
    <div class="card border-{{ $color }} shadow-sm mb-4" id="resultado-pago">
        <div class="card-header bg-{{ $color }} {{ $color === 'warning' ? '' : 'text-white' }} fs-5">
            <i class="bi {{ $icono }}"></i> {{ $titulo }}
        </div>
        <div class="card-body">
            @if ($resultado->error_message)<p class="mb-3">{{ $resultado->error_message }}</p>@endif
            <dl class="row mb-0">
                <dt class="col-sm-4">Orden de compra (buy_order)</dt><dd class="col-sm-8"><code>{{ $resultado->buy_order }}</code></dd>
                <dt class="col-sm-4">Monto</dt><dd class="col-sm-8">{{ clp($resultado->amount) }}</dd>
                @if ($resultado->authorization_code)
                    <dt class="col-sm-4">Código de autorización</dt><dd class="col-sm-8"><code>{{ $resultado->authorization_code }}</code></dd>
                @endif
                @if ($resultado->payment_type_code)
                    <dt class="col-sm-4">Tipo de pago</dt><dd class="col-sm-8">{{ $resultado->payment_type_code }} · {{ $resultado->paymentTypeLabel() }}@if ($resultado->installments_number) · {{ $resultado->installments_number }} cuotas @endif</dd>
                @endif
                @if ($resultado->card_last_digits)
                    <dt class="col-sm-4">Tarjeta</dt><dd class="col-sm-8">**** **** **** {{ $resultado->card_last_digits }}</dd>
                @endif
                @if ($resultado->response_code !== null)
                    <dt class="col-sm-4">Código de respuesta</dt><dd class="col-sm-8">{{ $resultado->response_code }} ({{ $resultado->tbk_status }})</dd>
                @endif
                <dt class="col-sm-4">Fecha</dt><dd class="col-sm-8">{{ ($resultado->transaction_date ?? $resultado->confirmed_at ?? $resultado->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</dd>
            </dl>
        </div>
    </div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Orden {{ $order->code }} @include('partials.status', ['status' => $order->status])</h1>
    <a href="{{ route('orders.index') }}">&larr; Mis órdenes</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Producto</th><th class="text-end">Precio</th><th class="text-center">Cant.</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                @foreach ($order->items as $item)
                    <tr><td>{{ $item->product_name }}</td><td class="text-end">{{ clp($item->unit_price) }}</td><td class="text-center">{{ $item->quantity }}</td><td class="text-end">{{ clp($item->subtotal) }}</td></tr>
                @endforeach
                </tbody>
                <tfoot><tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end">{{ clp($order->total) }}</td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                @if ($order->isPayable() && $order->user_id === auth()->id())
                    <p class="mb-2">Total a pagar: <strong class="fs-4">{{ clp($order->total) }}</strong></p>
                    <form method="POST" action="{{ route('webpay.pay', $order) }}" onsubmit="this.querySelector('button').disabled = true">
                        @csrf
                        <button class="btn btn-lg w-100 text-white" style="background:#d5004f"><i class="bi bi-credit-card"></i> {{ $order->transactions->isEmpty() ? 'Pagar con Webpay' : 'Reintentar pago con Webpay' }}</button>
                    </form>
                    <p class="small text-secondary mt-2 mb-0">Serás redirigido al formulario seguro de Webpay Plus (Transbank). Ambiente: {{ config('transbank.environment') }}.</p>
                @elseif ($order->status->value === 'pagado')
                    <p class="mb-0 text-success"><i class="bi bi-check-circle"></i> Pagada el {{ $order->paid_at?->format('d/m/Y H:i') }}.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($order->transactions->isNotEmpty())
    <h2 class="h5 mt-4">Intentos de pago</h2>
    <div class="card shadow-sm">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>buy_order</th><th>Fecha</th><th class="text-end">Monto</th><th>Estado</th><th>Autorización</th></tr></thead>
            <tbody>
            @foreach ($order->transactions as $tx)
                <tr><td><code>{{ $tx->buy_order }}</code></td><td>{{ $tx->created_at->format('d/m/Y H:i') }}</td><td class="text-end">{{ clp($tx->amount) }}</td><td>@include('partials.status', ['status' => $tx->status])</td><td>{{ $tx->authorization_code ?? '—' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
