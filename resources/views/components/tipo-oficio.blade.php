@props(['tipo'])

{{-- Emitido (sale) o recibido (entra): texto + icono decorativo. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-sm text-gray-800']) }}>
    <x-icon :name="$tipo === 'emitido' ? 'arrow-right' : 'inbox'" class="h-4 w-4 text-brand-teal" />
    {{ $tipo === 'emitido' ? 'Emitido' : 'Recibido' }}
</span>
