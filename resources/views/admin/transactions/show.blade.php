@extends('layouts.app')
@section('title', 'Transacción '.$tx->buy_order)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Transacción <code>{{ $tx->buy_order }}</code> @include('partials.status', ['status' => $tx->status])</h1>
    <a href="{{ route('admin.transactions.index') }}">&larr; Transacciones</a>
</div>
@if ($tx->is_demo)
    <div class="alert alert-light border"><i class="bi bi-info-circle"></i> Registro de demostración creado por el seeder: no corresponde a un pago real ni existe en Transbank.</div>
@endif
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm"><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-5">ID interno</dt><dd class="col-sm-7">{{ $tx->id }}</dd>
                <dt class="col-sm-5">Orden</dt><dd class="col-sm-7"><a href="{{ route('admin.orders.show', $tx->order) }}">{{ $tx->order->code }}</a> · {{ $tx->order->user->name }} ({{ $tx->order->user->email }})</dd>
                <dt class="col-sm-5">Monto</dt><dd class="col-sm-7">{{ clp($tx->amount) }}</dd>
                <dt class="col-sm-5">Token Transbank</dt><dd class="col-sm-7"><code class="token">{{ $tx->maskedToken() }}</code></dd>
                <dt class="col-sm-5">Estado Transbank</dt><dd class="col-sm-7">{{ $tx->tbk_status ?? '—' }}</dd>
                <dt class="col-sm-5">Código de respuesta</dt><dd class="col-sm-7">{{ $tx->response_code ?? '—' }}</dd>
                <dt class="col-sm-5">Código de autorización</dt><dd class="col-sm-7">{{ $tx->authorization_code ?? '—' }}</dd>
                <dt class="col-sm-5">Tipo de pago</dt><dd class="col-sm-7">{{ $tx->payment_type_code ? $tx->payment_type_code.' · '.$tx->paymentTypeLabel() : '—' }}</dd>
                <dt class="col-sm-5">Cuotas</dt><dd class="col-sm-7">{{ $tx->installments_number ?: '—' }}</dd>
                <dt class="col-sm-5">Tarjeta</dt><dd class="col-sm-7">{{ $tx->card_last_digits ? '**** '.$tx->card_last_digits : '—' }}</dd>
                <dt class="col-sm-5">VCI</dt><dd class="col-sm-7">{{ $tx->vci ?? '—' }}</dd>
                <dt class="col-sm-5">Fecha contable (MMDD)</dt><dd class="col-sm-7">{{ $tx->accounting_date ?? '—' }}</dd>
                <dt class="col-sm-5">Creada</dt><dd class="col-sm-7">{{ $tx->created_at->format('d/m/Y H:i:s') }}</dd>
                <dt class="col-sm-5">Fecha de la transacción</dt><dd class="col-sm-7">{{ $tx->transaction_date?->timezone(config('app.timezone'))->format('d/m/Y H:i:s') ?? '—' }}</dd>
                <dt class="col-sm-5">Confirmada / cerrada</dt><dd class="col-sm-7">{{ $tx->confirmed_at?->format('d/m/Y H:i:s') ?? '—' }}</dd>
                <dt class="col-sm-5">Mensaje</dt><dd class="col-sm-7">{{ $tx->error_message ?? '—' }}</dd>
            </dl>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm"><div class="card-body">
            <h2 class="h6">Consultar en Transbank</h2>
            <p class="small text-secondary">Llama a <code>status()</code> del SDK con el token de la transacción. Si el intento quedó en «Error de procesamiento» por un corte de conexión, se concilia con la respuesta.</p>
            <form method="POST" action="{{ route('admin.transactions.refresh', $tx) }}">
                @csrf
                <button class="btn btn-outline-primary" @disabled(! $tx->token)><i class="bi bi-arrow-repeat"></i> Consultar estado</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
