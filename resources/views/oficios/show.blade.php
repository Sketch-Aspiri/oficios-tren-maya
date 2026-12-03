<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1>Oficio {{ $oficio->folio ?? $oficio->numero_externo }}</h1>
            <div class="flex flex-wrap items-center gap-2">
                <x-estado-oficio :estado="$oficio->estado" />
                @if ($oficio->estaVencido()) <x-vencido-badge /> @endif
            </div>
        </div>
    </x-slot>

    <x-card title="Datos del oficio" class="max-w-4xl">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Tipo</dt><dd class="mt-1"><x-tipo-oficio :tipo="$oficio->tipo" /></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Estación</dt><dd class="mt-1 text-gray-900">{{ $oficio->estacion?->nombre ?? 'Zona' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Asunto</dt><dd class="mt-1 text-gray-900">{{ $oficio->asunto }}</dd></div>
            @if ($oficio->remitente)<div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Remitente</dt><dd class="mt-1 text-gray-900">{{ $oficio->remitente }}</dd></div>@endif
            @if ($oficio->destinatario)<div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Destinatario</dt><dd class="mt-1 text-gray-900">{{ $oficio->destinatario }}</dd></div>@endif
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Fecha del oficio</dt><dd class="mt-1 text-gray-900">{{ $oficio->fecha_oficio->format('d/m/Y') }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Fecha límite</dt><dd class="mt-1 text-gray-900">{{ $oficio->fecha_limite?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Registrado por</dt><dd class="mt-1 text-gray-900">{{ $oficio->creador?->name ?? '—' }}</dd></div>
            @if ($oficio->respondeA)<div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Responde a</dt><dd class="mt-1"><x-text-link :href="route('oficios.show', $oficio->respondeA->id)">{{ $oficio->respondeA->numero_externo ?? $oficio->respondeA->folio }}</x-text-link></dd></div>@endif
            @if ($oficio->adjunto_ruta)
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-gray-600">Archivo</dt><dd class="mt-1"><x-text-link :href="route('oficios.descargar', $oficio->id)">{{ $oficio->adjunto_nombre }}</x-text-link></dd></div>
            @endif
        </dl>
    </x-card>

    <x-card title="Turnado" class="max-w-4xl">
        <ul class="divide-y divide-brand-green/10">
            @forelse ($oficio->turnos()->with('usuario')->get() as $t)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm first:pt-0">
                    <div class="min-w-0">
                        <p class="font-medium text-gray-900">{{ $t->usuario->name }}</p>
                        @if ($t->instrucciones)<p class="text-gray-600">{{ $t->instrucciones }}</p>@endif
                    </div>
                    @if ($t->atendido_en)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-mint/20 px-2.5 py-0.5 text-xs font-medium text-brand-green"><span class="h-1.5 w-1.5 rounded-full bg-brand-teal" aria-hidden="true"></span>Atendido {{ $t->atendido_en->format('d/m/Y') }}</span>
                    @elseif ($t->user_id === auth()->id())
                        <form method="POST" action="{{ route('oficios.turnos.atender', [$oficio->id, $t->id]) }}">@csrf
                            <x-primary-button>Marcar atendido</x-primary-button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-900"><span class="h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>Pendiente</span>
                    @endif
                </li>
            @empty
                <li><x-empty-state icon="users" title="Sin turnar." class="!py-6" /></li>
            @endforelse
        </ul>

        @can('update', $oficio)
            @if ($candidatos->isNotEmpty())
                <form method="POST" action="{{ route('oficios.turnos.store', $oficio->id) }}" class="mt-4 space-y-3 border-t border-brand-green/10 pt-4">
                    @csrf
                    <div>
                        <x-input-label for="usuarios" value="Turnar a (puedes elegir varios)" required />
                        <x-select-input id="usuarios" name="usuarios[]" multiple size="5" class="mt-1 block w-full" required>
                            @foreach ($candidatos as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('usuarios')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="instrucciones" value="Instrucciones (opcional)" />
                        <textarea id="instrucciones" name="instrucciones" rows="2" maxlength="1000" class="mt-1 block w-full rounded-lg border-gray-500 shadow-sm focus:border-brand-teal focus:ring-2 focus:ring-brand-teal"></textarea>
                    </div>
                    <x-primary-button>Turnar</x-primary-button>
                </form>
            @endif
        @endcan
    </x-card>

    @can('update', $oficio)
        <x-card title="Estado" class="max-w-4xl">
            <form method="POST" action="{{ route('oficios.estado', $oficio->id) }}" class="flex flex-wrap items-end gap-3">
                @csrf @method('PUT')
                <div>
                    <x-input-label for="estado" value="Estado" />
                    <x-select-input id="estado" name="estado" class="mt-1 block">
                        @foreach (['registrado' => 'Registrado', 'en_atencion' => 'En atención', 'atendido' => 'Atendido'] as $k => $v)
                            <option value="{{ $k }}" @selected($oficio->estado === $k)>{{ $v }}</option>
                        @endforeach
                    </x-select-input>
                </div>
                <x-primary-button>Actualizar</x-primary-button>
            </form>
        </x-card>
    @endcan

    @can('delete', $oficio)
        <form method="POST" action="{{ route('oficios.destroy', $oficio->id) }}" x-data="confirmSubmit" data-confirm="¿Eliminar este oficio? Esta acción no se puede deshacer." x-on:submit="onSubmit">
            @csrf @method('DELETE')
            <x-danger-button>Eliminar oficio</x-danger-button>
        </form>
    @endcan
</x-app-layout>
