@extends('layouts.app')
@section('title', 'Pago no válido')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="alert alert-danger shadow-sm">
            <h1 class="h5"><i class="bi bi-shield-exclamation"></i> No se pudo procesar el retorno de Webpay</h1>
            <p class="mb-2">{{ $message }}</p>
            <a href="{{ route('orders.index') }}" class="alert-link">Ver mis órdenes</a>
        </div>
    </div>
</div>
@endsection
