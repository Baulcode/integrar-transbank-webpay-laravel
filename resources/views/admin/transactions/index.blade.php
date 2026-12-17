@extends('layouts.app')
@section('title', 'Transacciones')
@section('content')
<h1 class="h3 mb-3">Transacciones Webpay Plus</h1>
<form class="row g-2 mb-3" method="GET">
    <div class="col-auto">
        <select name="status" class="form-select">
            <option value="">Todos los estados</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected(request('status') === $estado->value)>{{ $estado->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control" title="Desde"></div>
    <div class="col-auto"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control" title="Hasta"></div>
    <div class="col-auto"><button class="btn btn-primary">Filtrar</button> <a class="btn btn-link" href="{{ route('admin.transactions.index') }}">Limpiar</a></div>
</form>
<div class="card shadow-sm">@include('admin.transactions._table')</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
