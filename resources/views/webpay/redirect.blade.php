@extends('layouts.app')
@section('title', 'Redirigiendo a Webpay')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm text-center">
            <div class="card-body p-4">
                <div class="spinner-border text-danger mb-3" role="status"></div>
                <h1 class="h4">Redirigiendo a Webpay Plus…</h1>
                <p class="text-secondary">Transacción creada en Transbank. Te llevamos al formulario de pago seguro.</p>
                <dl class="row text-start small bg-light rounded p-2 mx-0">
                    <dt class="col-5">Orden</dt><dd class="col-7">{{ $order->code }}</dd>
                    <dt class="col-5">buy_order</dt><dd class="col-7"><code>{{ $tx->buy_order }}</code></dd>
                    <dt class="col-5">Monto</dt><dd class="col-7">{{ clp($tx->amount) }}</dd>
                    <dt class="col-5">Token</dt><dd class="col-7"><code class="token">{{ $tx->maskedToken() }}</code></dd>
                    <dt class="col-5 mb-0">Destino</dt><dd class="col-7 mb-0 text-break">{{ $tx->payment_url }}</dd>
                </dl>
                {{-- Webpay Plus: se envía token_ws por POST a la URL que devolvió create() --}}
                <form id="webpay-form" method="POST" action="{{ $tx->payment_url }}">
                    <input type="hidden" name="token_ws" value="{{ $tx->token }}">
                    <button type="submit" class="btn btn-lg text-white" style="background:#d5004f">Ir a pagar a Webpay</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    // Envío automático; el botón queda como alternativa si JavaScript está desactivado.
    setTimeout(() => document.getElementById('webpay-form').submit(), 1200);
</script>
@endsection
