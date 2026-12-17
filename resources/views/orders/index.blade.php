@extends('layouts.app')
@section('title', 'Mis órdenes')
@section('content')
<h1 class="h3 mb-3">Mis órdenes</h1>
<div class="card shadow-sm">
    <table class="table mb-0">
        <thead class="table-light"><tr><th>Orden</th><th>Fecha</th><th>Productos</th><th class="text-end">Total</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td class="fw-semibold">{{ $order->code }}</td>
                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                <td class="small">{{ $order->items->map(fn ($i) => $i->quantity.' × '.$i->product_name)->join(', ') }}</td>
                <td class="text-end">{{ clp($order->total) }}</td>
                <td>@include('partials.status', ['status' => $order->status])</td>
                <td class="text-end"><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">Todavía no tienes órdenes. <a href="{{ route('products.index') }}">Ver productos</a></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
