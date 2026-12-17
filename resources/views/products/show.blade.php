@extends('layouts.app')
@section('title', $product->name)
@section('content')
<nav class="mb-3"><a href="{{ route('products.index') }}">&larr; Productos</a></nav>
<div class="card shadow-sm">
    <div class="card-body p-4 row g-4">
        <div class="col-md-3 text-center"><i class="bi {{ $product->icon }}" style="font-size:6rem;color:#d5004f"></i></div>
        <div class="col-md-9">
            <h1 class="h3">{{ $product->name }}</h1>
            <p class="lead">{{ $product->summary }}</p>
            <p>{{ $product->description }}</p>
            <p class="fs-3 fw-bold mb-3">{{ clp($product->price) }} <small class="fs-6 text-secondary">CLP, IVA incluido</small></p>
            @auth
                <form method="POST" action="{{ route('orders.store', $product) }}" class="row g-2 align-items-center">
                    @csrf
                    <div class="col-auto"><label for="quantity" class="col-form-label">Cantidad</label></div>
                    <div class="col-auto">
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="10" class="form-control @error('quantity') is-invalid @enderror" style="width:6rem">
                    </div>
                    <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-cart-check"></i> Crear orden de compra</button></div>
                    @error('quantity')<div class="text-danger small">{{ $message }}</div>@enderror
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Inicia sesión para comprar</a>
            @endauth
        </div>
    </div>
</div>
@endsection
