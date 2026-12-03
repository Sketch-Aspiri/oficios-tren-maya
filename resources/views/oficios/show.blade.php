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

        <section class="bg-white p-6 shadow-sm rounded space-y-3" aria-labelledby="turnos-titulo">
            <h3 id="turnos-titulo" class="font-semibold">Turnado</h3>
            @forelse ($oficio->turnos()->with('usuario')->get() as $t)
                <div class="flex items-center justify-between text-sm border-t pt-2">
                    <div>
                        {{ $t->usuario->name }}
                        @if ($t->instrucciones)<span class="block text-gray-500">{{ $t->instrucciones }}</span>@endif
                    </div>
                    @if ($t->atendido_en)
                        <span class="text-green-700">Atendido {{ $t->atendido_en->format('d/m/Y') }}</span>
                    @elseif ($t->user_id === auth()->id())
                        <form method="POST" action="{{ route('oficios.turnos.atender', [$oficio->id, $t->id]) }}">@csrf
                            <x-primary-button>Marcar atendido</x-primary-button>
                        </form>
                    @else
                        <span class="text-gray-500">Pendiente</span>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">Sin turnar.</p>
            @endforelse

            @can('update', $oficio)
                @if ($candidatos->isNotEmpty())
                    <form method="POST" action="{{ route('oficios.turnos.store', $oficio->id) }}" class="border-t pt-3 space-y-2">
                        @csrf
                        <x-input-label for="usuarios" value="Turnar a (puedes elegir varios)" />
                        <select id="usuarios" name="usuarios[]" multiple size="5" class="block w-full border-gray-300 rounded-md" required>
                            @foreach ($candidatos as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                        <x-input-error :messages="$errors->get('usuarios')" />
                        <x-input-label for="instrucciones" value="Instrucciones (opcional)" />
                        <textarea id="instrucciones" name="instrucciones" rows="2" maxlength="1000" class="block w-full border-gray-300 rounded-md"></textarea>
                        <x-primary-button>Turnar</x-primary-button>
                    </form>
                @endif
            @endcan
        </section>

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
