@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Iniciar sesión</h1>
                <form method="POST" action="{{ url('/login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Recordarme</label>
                    </div>
                    <button class="btn btn-primary w-100">Entrar</button>
                </form>
            </div>
        </div>
        <div class="card mt-3 border-info">
            <div class="card-body small">
                <strong>Usuarios de prueba</strong> (contraseña <code>password</code>):
                <ul class="mb-0 mt-1">
                    <li><code>admin@ejemplo.cl</code> · administrador</li>
                    <li><code>camila@ejemplo.cl</code> · cliente</li>
                    <li><code>diego@ejemplo.cl</code> · cliente</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
