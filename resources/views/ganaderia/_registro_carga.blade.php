{{--
    Encabezado de las pantallas de corrección: la tropa, quién cargó el dato y la última corrección.
    Variables: $registro (tratamiento, entrega de alimento o pesada, con tropa, user y editor cargados).
--}}
@php $tropa = $registro->tropa; @endphp
<div class="registro-carga mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('ganaderia.tropas.show', $tropa) }}" class="fw-semibold fs-5 text-success text-decoration-none">Tropa {{ $tropa->codigo }}</a>
        @if ($tropa->nombre) <span class="text-muted">· {{ $tropa->nombre }}</span> @endif
        <span class="text-muted">· {{ $tropa->deposito->nombre ?? '—' }} ({{ $tropa->establecimiento->nombre ?? '—' }})</span>
    </div>
    <div class="small text-muted mt-1">
        Cargó <strong>{{ $registro->user->name ?? '—' }}</strong> el {{ $registro->created_at?->format('d/m/Y H:i') }}
        @if ($registro->editado_at)
            · Última corrección: <strong>{{ $registro->editor->name ?? '—' }}</strong> el {{ $registro->editado_at->format('d/m/Y H:i') }}
        @endif
    </div>
</div>

<style>
    .registro-carga { border: 1px solid #badcc4; background: #edf8f0; border-radius: 12px; padding: 12px 16px; }
    .editar-wrap { max-width: 900px; margin: 0 auto; }
</style>
