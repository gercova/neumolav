{{-- La firma se apoya en la línea sin llegar al texto del sello. Va antes que el texto para que una imagen con fondo blanco no lo tape. --}}
@php
    $scale = min(200 / $signature['width'], 130 / $signature['height']);
    $height = round($signature['height'] * $scale);
@endphp
<div style="height: {{ $height }}px; margin-bottom: -5px; text-align: center;">
    <img src="{{ $signature['src'] }}" style="width: {{ round($signature['width'] * $scale) }}px; height: {{ $height }}px;" alt="Firma Digital">
</div>
