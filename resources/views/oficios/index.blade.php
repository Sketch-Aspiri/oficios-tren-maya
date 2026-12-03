<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1>Oficios y correspondencia</h1>
            @can('create', App\Models\Oficio::class)
                <div class="flex flex-wrap gap-2">
                    <x-primary-button :href="route('oficios.create', ['tipo' => 'emitido'])">Nuevo emitido</x-primary-button>
                    <x-secondary-button :href="route('oficios.create', ['tipo' => 'recibido'])">Nuevo recibido</x-secondary-button>
                </div>
            @endcan
        </div>
    </x-slot>

    <x-card>
        <form method="GET" action="{{ route('oficios.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto_auto] lg:items-end">
            <div>
                <x-input-label for="q" value="Buscar" />
                <x-text-input id="q" name="q" type="search" class="mt-1 block w-full" :value="request('q')" placeholder="Folio, número o asunto" />
            </div>
            <div>
                <x-input-label for="tipo" value="Tipo" />
                <x-select-input id="tipo" name="tipo" class="mt-1 block w-full">
                    <option value="">Todos</option>
                    <option value="emitido" @selected(request('tipo') === 'emitido')>Emitidos</option>
                    <option value="recibido" @selected(request('tipo') === 'recibido')>Recibidos</option>
                </x-select-input>
            </div>
            <div>
                <x-input-label for="estado" value="Estado" />
                <x-select-input id="estado" name="estado" class="mt-1 block w-full">
                    <option value="">Todos</option>
                    <option value="registrado" @selected(request('estado') === 'registrado')>Registrado</option>
                    <option value="en_atencion" @selected(request('estado') === 'en_atencion')>En atención</option>
                    <option value="atendido" @selected(request('estado') === 'atendido')>Atendido</option>
                </x-select-input>
            </div>
            <label for="vencidos" class="inline-flex min-h-[44px] items-center gap-2 text-sm text-gray-800">
                <input id="vencidos" type="checkbox" name="vencidos" value="1" @checked(request()->boolean('vencidos')) class="h-5 w-5 rounded border-gray-500 text-brand-green shadow-sm focus:ring-2 focus:ring-brand-teal">
                Solo vencidos
            </label>
            <div class="flex gap-2">
                <x-primary-button>Filtrar</x-primary-button>
                @if (request()->hasAny(['q', 'tipo', 'estado', 'vencidos']))
                    <x-secondary-button :href="route('oficios.index')">Limpiar</x-secondary-button>
                @endif
            </div>
        </form>
    </x-card>

    @if ($oficios->isEmpty())
        <x-card>
            <x-empty-state icon="mail" title="No hay oficios con estos filtros." description="Cambia la búsqueda o registra un oficio nuevo." />
        </x-card>
    @else
        <x-table caption="Oficios">
            <thead>
                <tr>
                    <th scope="col" class="px-4 py-3">Folio / Número</th>
                    <th scope="col" class="px-4 py-3">Tipo</th>
                    <th scope="col" class="px-4 py-3">Asunto</th>
                    <th scope="col" class="hidden px-4 py-3 md:table-cell">Estación</th>
                    <th scope="col" class="hidden px-4 py-3 md:table-cell">Fecha</th>
                    <th scope="col" class="px-4 py-3">Límite</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-brand-green/10">
                @foreach ($oficios as $o)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 font-medium"><a class="text-brand-teal underline underline-offset-2 hover:text-brand-green focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal" href="{{ route('oficios.show', $o->id) }}">{{ $o->folio ?? $o->numero_externo ?? '#'.$o->id }}</a></td>
                        <td class="px-4 py-3"><x-tipo-oficio :tipo="$o->tipo" /></td>
                        <td class="max-w-xs px-4 py-3">{{ $o->asunto }}</td>
                        <td class="hidden px-4 py-3 md:table-cell">{{ $o->estacion?->nombre ?? 'Zona' }}</td>
                        <td class="hidden whitespace-nowrap px-4 py-3 md:table-cell">{{ $o->fecha_oficio->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $o->fecha_limite?->format('d/m/Y') ?? '—' }}
                            @if ($o->estaVencido()) <x-vencido-badge class="ml-1" /> @endif
                        </td>
                        <td class="px-4 py-3"><x-estado-oficio :estado="$o->estado" /></td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        {{ $oficios->links() }}
    @endif
</x-app-layout>
