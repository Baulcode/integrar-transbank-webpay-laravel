@extends('layouts.app')
@section('title', 'Panel de pagos')
@section('content')
<h1 class="h3 mb-3"><i class="bi bi-speedometer2"></i> Panel de pagos Webpay Plus</h1>
<div class="row g-3 mb-4">
    <div class="col-md-4 col-xl-2"><div class="card shadow-sm h-100"><div class="card-body"><div class="text-secondary small">Órdenes</div><div class="kpi">{{ $ordenes }}</div></div></div></div>
    <div class="col-md-8 col-xl-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="text-secondary small">Total de órdenes pagadas</div><div class="kpi text-success">{{ clp($recaudado) }}</div></div></div></div>
    @foreach ($estados as $estado)
        @continue($estado->value === 'pendiente' && ! isset($porEstado[$estado->value]))
        <div class="col-6 col-md-3 col-xl">
            <a class="text-decoration-none" href="{{ route('admin.transactions.index', ['status' => $estado->value]) }}">
                <div class="card shadow-sm h-100"><div class="card-body">
                    <div class="small">@include('partials.status', ['status' => $estado])</div>
                    <div class="kpi text-body">{{ $porEstado[$estado->value]->total ?? 0 }}</div>
                    <div class="small text-secondary">{{ clp($porEstado[$estado->value]->monto ?? 0) }}</div>
                </div></div>
            </a>
        </div>
    @endforeach
</div>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between"><strong>Últimas transacciones</strong><a href="{{ route('admin.transactions.index') }}">Ver todas</a></div>
    @include('admin.transactions._table', ['transactions' => $ultimas])
</div>
@endsection
