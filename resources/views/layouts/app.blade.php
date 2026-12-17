<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tienda') · Webpay Plus + Laravel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7fb; }
        .navbar-brand span { color: #d5004f; }
        .producto-icono { font-size: 3rem; color: #d5004f; }
        .table td, .table th { vertical-align: middle; }
        .kpi { font-size: 1.6rem; font-weight: 700; }
        code.token { font-size: .8rem; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('products.index') }}"><i class="bi bi-credit-card-2-front"></i> Tienda <span>Webpay</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="{{ route('products.index') }}">Productos</a></li>
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('orders.index') }}">Mis órdenes</a></li>
                    @can('admin')
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i> Panel</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.orders.index') }}">Órdenes</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.transactions.index') }}">Transacciones</a></li>
                    @endcan
                @endauth
            </ul>
            <span class="badge rounded-pill {{ config('transbank.environment') === 'production' ? 'text-bg-danger' : 'text-bg-info' }} me-3">
                Transbank: {{ config('transbank.environment') === 'production' ? 'PRODUCCIÓN' : 'integración' }}
            </span>
            @auth
                <span class="me-2 text-secondary"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Salir</button></form>
            @else
                <a class="btn btn-sm btn-primary" href="{{ route('login') }}">Iniciar sesión</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container pb-5">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="text-center text-secondary small pb-4">
    Proyecto de ejemplo · Integrar Transbank WebPay en Laravel · Pagos de prueba en el ambiente de integración
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
