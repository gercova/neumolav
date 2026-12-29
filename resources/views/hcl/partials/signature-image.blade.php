{{-- La firma cruza la línea y el sello. Va antes que el texto para que una imagen con fondo blanco no lo tape. --}}
@php
    $scale = min(200 / $signature['width'], 130 / $signature['height']);
    $height = round($signature['height'] * $scale);
    $overlap = round($height * 0.5);
@endphp
<div style="height: {{ $height }}px; margin-bottom: -{{ $overlap }}px; text-align: center;">
    <img src="{{ $signature['src'] }}" style="width: {{ round($signature['width'] * $scale) }}px; height: {{ $height }}px;" alt="Firma Digital">
</div>
