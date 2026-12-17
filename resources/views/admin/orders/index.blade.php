@extends('layouts.app')
@section('title', 'Órdenes')
@section('content')
<h1 class="h3 mb-3">Órdenes</h1>
<form class="row g-2 mb-3" method="GET">
    <div class="col-auto">
        <select name="status" class="form-select">
            <option value="">Todos los estados</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected(request('status') === $estado->value)>{{ $estado->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Código o email"></div>
    <div class="col-auto"><button class="btn btn-primary">Filtrar</button> <a class="btn btn-link" href="{{ route('admin.orders.index') }}">Limpiar</a></div>
</form>
<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Orden</th><th>Cliente</th><th>Fecha</th><th class="text-end">Total</th><th>Estado</th><th>Intentos</th><th>Pagada</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td class="fw-semibold">{{ $order->code }}</td>
                <td class="small">{{ $order->user->name }}<br><span class="text-secondary">{{ $order->user->email }}</span></td>
                <td class="small">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                <td class="text-end">{{ clp($order->total) }}</td>
                <td>@include('partials.status', ['status' => $order->status])</td>
                <td>{{ $order->transactions_count }}</td>
                <td class="small">{{ $order->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.orders.show', $order) }}">Detalle</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-secondary py-4">No hay órdenes con estos filtros.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
