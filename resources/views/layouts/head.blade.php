{{-- <head> compartido por layouts app y guest. Todo se sirve desde el mismo origen (CSP). --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#06534D">

@php
    // Título propio de cada pantalla: la ranura "title" o el primer <h1> de la cabecera o del contenido.
    $tituloPagina = trim(html_entity_decode((string) ($title ?? ''), ENT_QUOTES | ENT_HTML5));
    if ($tituloPagina === '' && preg_match('~<h1\b[^>]*>(.*?)</h1>~s', (string) ($header ?? '').(string) ($slot ?? ''), $coincidencia)) {
        $tituloPagina = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($coincidencia[1]), ENT_QUOTES | ENT_HTML5)));
    }
@endphp
<title>{{ $tituloPagina !== '' ? $tituloPagina.' · ' : '' }}{{ config('app.name') }}</title>

<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" sizes="256x256">
<link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

{{-- Tema claro/oscuro antes de pintar (archivo propio, síncrono; sin scripts en línea por la CSP). --}}
<script src="{{ asset('js/tema.js') }}"></script>
<script src="{{ asset('js/accesibilidad-inicial.js') }}?v=2"></script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
