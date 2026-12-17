<div class="table-responsive">
<table class="table table-hover mb-0">
    <thead class="table-light"><tr><th>#</th><th>buy_order</th><th>Orden</th><th>Cliente</th><th>Fecha</th><th class="text-end">Monto</th><th>Estado</th><th>Cód. resp.</th><th>Autorización</th><th>Tipo</th><th></th></tr></thead>
    <tbody>
    @forelse ($transactions as $tx)
        <tr>
            <td>{{ $tx->id }}</td>
            <td><code>{{ $tx->buy_order }}</code>@if ($tx->is_demo) <span class="badge text-bg-light border" title="Dato de ejemplo del seeder: no es un pago real">demo</span>@endif</td>
            <td><a href="{{ route('admin.orders.show', $tx->order_id) }}">{{ $tx->order->code }}</a></td>
            <td class="small">{{ $tx->order->user->email }}</td>
            <td class="small">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
            <td class="text-end">{{ clp($tx->amount) }}</td>
            <td>@include('partials.status', ['status' => $tx->status])</td>
            <td>{{ $tx->response_code ?? '—' }}</td>
            <td>{{ $tx->authorization_code ?? '—' }}</td>
            <td>{{ $tx->payment_type_code ?? '—' }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.transactions.show', $tx) }}">Detalle</a></td>
        </tr>
    @empty
        <tr><td colspan="11" class="text-center text-secondary py-4">No hay transacciones con estos filtros.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
