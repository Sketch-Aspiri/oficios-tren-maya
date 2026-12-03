<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Oficio {{ $oficio->folio ?? $oficio->numero_externo }}
        </h2>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div role="status" class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif

        <dl class="bg-white p-6 shadow-sm rounded grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-gray-500">Tipo</dt><dd>{{ $oficio->tipo === 'emitido' ? 'Emitido' : 'Recibido' }}</dd></div>
            <div><dt class="text-gray-500">Estación</dt><dd>{{ $oficio->estacion?->nombre ?? 'Zona' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">Asunto</dt><dd>{{ $oficio->asunto }}</dd></div>
            @if ($oficio->remitente)<div><dt class="text-gray-500">Remitente</dt><dd>{{ $oficio->remitente }}</dd></div>@endif
            @if ($oficio->destinatario)<div><dt class="text-gray-500">Destinatario</dt><dd>{{ $oficio->destinatario }}</dd></div>@endif
            <div><dt class="text-gray-500">Fecha del oficio</dt><dd>{{ $oficio->fecha_oficio->format('d/m/Y') }}</dd></div>
            <div><dt class="text-gray-500">Fecha límite</dt><dd>{{ $oficio->fecha_limite?->format('d/m/Y') ?? '—' }} @if ($oficio->estaVencido()) <span class="text-red-700 font-semibold">(vencido)</span> @endif</dd></div>
            <div><dt class="text-gray-500">Registrado por</dt><dd>{{ $oficio->creador?->name ?? '—' }}</dd></div>
            @if ($oficio->respondeA)<div><dt class="text-gray-500">Responde a</dt><dd><a class="underline" href="{{ route('oficios.show', $oficio->respondeA->id) }}">{{ $oficio->respondeA->numero_externo ?? $oficio->respondeA->folio }}</a></dd></div>@endif
            @if ($oficio->adjunto_ruta)
                <div class="sm:col-span-2"><dt class="text-gray-500">Archivo</dt><dd><a class="text-indigo-700 underline" href="{{ route('oficios.descargar', $oficio->id) }}">{{ $oficio->adjunto_nombre }}</a></dd></div>
            @endif
        </dl>

        @can('update', $oficio)
            <form method="POST" action="{{ route('oficios.estado', $oficio->id) }}" class="bg-white p-6 shadow-sm rounded flex items-end gap-3">
                @csrf @method('PUT')
                <div>
                    <x-input-label for="estado" value="Estado" />
                    <select id="estado" name="estado" class="mt-1 border-gray-300 rounded-md">
                        @foreach (['registrado' => 'Registrado', 'en_atencion' => 'En atención', 'atendido' => 'Atendido'] as $k => $v)
                            <option value="{{ $k }}" @selected($oficio->estado === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <x-primary-button>Actualizar</x-primary-button>
            </form>
        @endcan

        @can('delete', $oficio)
            <form method="POST" action="{{ route('oficios.destroy', $oficio->id) }}" onsubmit="return confirm('¿Eliminar este oficio?')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-700 underline">Eliminar oficio</button>
            </form>
        @endcan
    </div>
</x-app-layout>
