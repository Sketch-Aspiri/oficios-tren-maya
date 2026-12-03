@props(['estado'])

@php
    [$clases, $punto, $texto] = match ($estado) {
        \App\Models\Oficio::EN_ATENCION => ['bg-sky-100 text-sky-900', 'bg-sky-600', 'En atención'],
        \App\Models\Oficio::ATENDIDO => ['bg-brand-mint/20 text-brand-green', 'bg-brand-teal', 'Atendido'],
        default => ['bg-gray-200 text-gray-800', 'bg-gray-500', 'Registrado'],
    };
@endphp

{{-- El estado se comunica con texto; el punto es solo decorativo. --}}
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {$clases}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $punto }}" aria-hidden="true"></span>
    {{ $texto }}
</span>
