<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Oficios y correspondencia</h2>
            @can('create', App\Models\Oficio::class)
                <div class="flex gap-2">
                    <a href="{{ route('oficios.create', ['tipo' => 'emitido']) }}" class="px-3 py-2 bg-gray-800 text-white rounded-md text-sm">Nuevo emitido</a>
                    <a href="{{ route('oficios.create', ['tipo' => 'recibido']) }}" class="px-3 py-2 bg-white border border-gray-300 rounded-md text-sm">Nuevo recibido</a>
                </div>
            @endcan
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if (session('status'))
            <div role="status" class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif

        <form method="GET" class="flex flex-wrap gap-2 items-end bg-white p-4 rounded shadow-sm">
            <div>
                <label for="q" class="block text-sm text-gray-600">Buscar</label>
                <input id="q" name="q" value="{{ request('q') }}" class="border-gray-300 rounded-md" placeholder="Folio, número o asunto">
            </div>
            <div>
                <label for="tipo" class="block text-sm text-gray-600">Tipo</label>
                <select id="tipo" name="tipo" class="border-gray-300 rounded-md">
                    <option value="">Todos</option>
                    <option value="emitido" @selected(request('tipo') === 'emitido')>Emitidos</option>
                    <option value="recibido" @selected(request('tipo') === 'recibido')>Recibidos</option>
                </select>
            </div>
            <div>
                <label for="estado" class="block text-sm text-gray-600">Estado</label>
                <select id="estado" name="estado" class="border-gray-300 rounded-md">
                    <option value="">Todos</option>
                    <option value="registrado" @selected(request('estado') === 'registrado')>Registrado</option>
                    <option value="en_atencion" @selected(request('estado') === 'en_atencion')>En atención</option>
                    <option value="atendido" @selected(request('estado') === 'atendido')>Atendido</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="vencidos" value="1" @checked(request()->boolean('vencidos'))> Solo vencidos</label>
            <button class="px-3 py-2 bg-gray-800 text-white rounded-md text-sm">Filtrar</button>
        </form>

        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left">
                    <tr>
                        <th scope="col" class="p-3">Folio / Número</th>
                        <th scope="col" class="p-3">Tipo</th>
                        <th scope="col" class="p-3">Asunto</th>
                        <th scope="col" class="p-3">Estación</th>
                        <th scope="col" class="p-3">Fecha</th>
                        <th scope="col" class="p-3">Límite</th>
                        <th scope="col" class="p-3">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($oficios as $o)
                        <tr class="border-t">
                            <td class="p-3"><a class="text-indigo-700 underline" href="{{ route('oficios.show', $o->id) }}">{{ $o->folio ?? $o->numero_externo ?? '#'.$o->id }}</a></td>
                            <td class="p-3">{{ $o->tipo === 'emitido' ? 'Emitido' : 'Recibido' }}</td>
                            <td class="p-3">{{ $o->asunto }}</td>
                            <td class="p-3">{{ $o->estacion?->nombre ?? 'Zona' }}</td>
                            <td class="p-3">{{ $o->fecha_oficio->format('d/m/Y') }}</td>
                            <td class="p-3">
                                {{ $o->fecha_limite?->format('d/m/Y') ?? '—' }}
                                @if ($o->estaVencido()) <span class="text-red-700 font-semibold">(vencido)</span> @endif
                            </td>
                            <td class="p-3">{{ ucfirst(str_replace('_', ' ', $o->estado)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-gray-500">No hay oficios con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $oficios->links() }}
    </div>
</x-app-layout>
