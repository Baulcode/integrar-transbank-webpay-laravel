@extends('layouts.app')
@section('title', 'Productos')
@section('content')
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h1 class="h3 mb-0">Productos de demostración</h1>
        <p class="text-secondary mb-0">Precios en pesos chilenos (CLP). El pago se hace con Webpay Plus en el ambiente de integración.</p>
    </div>
</div>
<div class="row g-3">
    @foreach ($products as $product)
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <i class="bi {{ $product->icon }} producto-icono"></i>
                    <h2 class="h5 mt-2">{{ $product->name }}</h2>
                    <p class="text-secondary small">{{ $product->summary }}</p>
                </div>
                <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                    <span class="fs-5 fw-bold">{{ clp($product->price) }}</span>
                    <a href="{{ route('products.show', $product) }}" class="btn btn-outline-primary btn-sm">Ver detalle</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
