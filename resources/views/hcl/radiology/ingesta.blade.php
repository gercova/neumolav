@extends('layouts.app')
@section('title', config('global.site_name') . ' - Radiología - Ingesta de Imágenes')
@section('content')
    <div id="vue-radiology-ingesta"></div>
@endsection
@push('scripts')
    @vite(['resources/js/modules/radiology-ingesta.js'])
@endpush

