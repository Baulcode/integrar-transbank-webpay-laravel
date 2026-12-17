@extends('layouts.app')
@section('title', 'Orden '.$order->code)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Orden {{ $order->code }} @include('partials.status', ['status' => $order->status])</h1>
    <a href="{{ route('admin.orders.index') }}">&larr; Órdenes</a>
</div>
<div class="row g-4 mb-4">
    <div class="col-md-5">
        <div class="card shadow-sm"><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-5">Cliente</dt><dd class="col-7">{{ $order->user->name }}<br><span class="small text-secondary">{{ $order->user->email }}</span></dd>
                <dt class="col-5">Creada</dt><dd class="col-7">{{ $order->created_at->format('d/m/Y H:i') }}</dd>
                <dt class="col-5">Pagada</dt><dd class="col-7">{{ $order->paid_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                <dt class="col-5">Total</dt><dd class="col-7 fw-bold">{{ clp($order->total) }}</dd>
            </dl>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card shadow-sm">
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Producto</th><th class="text-end">Precio</th><th class="text-center">Cant.</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                @foreach ($order->items as $item)
                    <tr><td>{{ $item->product_name }}</td><td class="text-end">{{ clp($item->unit_price) }}</td><td class="text-center">{{ $item->quantity }}</td><td class="text-end">{{ clp($item->subtotal) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
<h2 class="h5">Intentos de pago</h2>
<div class="card shadow-sm">
    @include('admin.transactions._table', ['transactions' => $order->transactions->each(fn ($t) => $t->setRelation('order', $order))])
</div>
@endsection
