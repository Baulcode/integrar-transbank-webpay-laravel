@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $clave => $color)
    @if (session($clave))
        <div class="alert alert-{{ $color }} alert-dismissible fade show">
            {{ session($clave) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
@endforeach
