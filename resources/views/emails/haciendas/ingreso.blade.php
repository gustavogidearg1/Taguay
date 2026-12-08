@component('mail::message')
# Ingreso de hacienda

Se registró un ingreso de hacienda en el sistema Taguay.

@component('mail::table')
| Dato | Valor |
|:-----|:------|
| **Tropa** | {{ $tropa->codigo }}{{ $tropa->nombre ? ' · ' . $tropa->nombre : '' }} |
| **Fecha** | {{ optional($ingreso?->fecha)->format('d/m/Y') }} |
| **Origen** | {{ $ingreso?->subtipo_label }} |
| **Categoría** | {{ $tropa->categoria->nombre ?? '-' }} |
| **Cabezas** | {{ number_format((int) ($ingreso?->cabezas ?? 0), 0, ',', '.') }} |
| **Kilos** | {{ number_format((float) ($ingreso?->kilos ?? 0), 0, ',', '.') }} kg |
| **Establecimiento** | {{ $tropa->establecimiento->nombre ?? '-' }} |
| **Depósito** | {{ $tropa->deposito->nombre ?? '-' }} |
| **Tenencia** | {{ $tropa->tenencia_label }}{{ $tropa->propietario ? ' · ' . $tropa->propietario->name : '' }} |
@if ($ingreso?->vendedor)
| **Vendedor** | {{ $ingreso->vendedor->name }} |
@endif
@if ($ingreso?->consignatario)
| **Consignatario** | {{ $ingreso->consignatario->name }} |
@endif
@if ($ingreso?->transportista || $ingreso?->patente)
| **Transporte** | {{ trim(($ingreso->transportista ?? '') . ' ' . ($ingreso->patente ?? '')) }} |
@endif
@if ($ingreso?->documento_numero)
| **Documento** | {{ trim(($ingreso->documento_tipo ?? '') . ' ' . $ingreso->documento_numero) }} |
@endif
| **Cargó** | {{ $ingreso?->user->name ?? '-' }} |
@endcomponent

@if ($ingreso?->observacion)
**Observación:** {{ $ingreso->observacion }}
@endif

@component('mail::button', ['url' => route('ganaderia.tropas.show', $tropa)])
Ver la tropa
@endcomponent

Sistema Taguay
@endcomponent
