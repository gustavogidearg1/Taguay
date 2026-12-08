{{-- Mensajes de resultado, compartidos por las pantallas de Ganadería --}}
@if (session('success'))
    <div class="alert alert-success d-flex align-items-center"><i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger d-flex align-items-center"><i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">
        <i class="fa-solid fa-triangle-exclamation me-1"></i> Revisá los datos:
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </div>
@endif
