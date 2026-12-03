<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $tipo === 'emitido' ? 'Nuevo oficio emitido' : 'Nuevo oficio recibido' }}
        </h2>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('oficios.store') }}" enctype="multipart/form-data" class="bg-white p-6 shadow-sm rounded space-y-4">
            @csrf
            <input type="hidden" name="tipo" value="{{ $tipo }}">

            @if ($tipo === 'emitido')
                <p class="text-sm text-gray-600">El folio se asigna automáticamente al guardar.</p>
            @endif

            @if ($jefatura)
                <div>
                    <x-input-label for="estacion_id" value="Estación (vacío = Zona)" />
                    <select id="estacion_id" name="estacion_id" class="mt-1 block w-full border-gray-300 rounded-md">
                        <option value="">Zona</option>
                        @foreach ($estaciones as $e)
                            <option value="{{ $e->id }}" @selected(old('estacion_id') == $e->id)>{{ $e->nombre }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('estacion_id')" class="mt-2" />
                </div>
            @endif

            @if ($tipo === 'recibido')
                <div>
                    <x-input-label for="numero_externo" value="Número de oficio recibido" />
                    <x-text-input id="numero_externo" name="numero_externo" class="mt-1 block w-full" :value="old('numero_externo')" required />
                    <x-input-error :messages="$errors->get('numero_externo')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="remitente" value="Remitente" />
                    <x-text-input id="remitente" name="remitente" class="mt-1 block w-full" :value="old('remitente')" required />
                    <x-input-error :messages="$errors->get('remitente')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="fecha_recepcion" value="Fecha de recepción" />
                    <x-text-input id="fecha_recepcion" type="date" name="fecha_recepcion" class="mt-1 block" :value="old('fecha_recepcion')" />
                    <x-input-error :messages="$errors->get('fecha_recepcion')" class="mt-2" />
                </div>
            @else
                <div>
                    <x-input-label for="destinatario" value="Destinatario" />
                    <x-text-input id="destinatario" name="destinatario" class="mt-1 block w-full" :value="old('destinatario')" required />
                    <x-input-error :messages="$errors->get('destinatario')" class="mt-2" />
                </div>
            @endif

            <div>
                <x-input-label for="asunto" value="Asunto" />
                <x-text-input id="asunto" name="asunto" class="mt-1 block w-full" :value="old('asunto')" required />
                <x-input-error :messages="$errors->get('asunto')" class="mt-2" />
            </div>

            <div class="flex gap-4 flex-wrap">
                <div>
                    <x-input-label for="fecha_oficio" value="Fecha del oficio" />
                    <x-text-input id="fecha_oficio" type="date" name="fecha_oficio" class="mt-1 block" :value="old('fecha_oficio', now()->toDateString())" required />
                    <x-input-error :messages="$errors->get('fecha_oficio')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="fecha_limite" value="Fecha límite de respuesta (opcional)" />
                    <x-text-input id="fecha_limite" type="date" name="fecha_limite" class="mt-1 block" :value="old('fecha_limite')" />
                    <x-input-error :messages="$errors->get('fecha_limite')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="adjunto" value="Archivo (PDF, Word o imagen, máx. 15 MB)" />
                <input id="adjunto" type="file" name="adjunto" class="mt-1 block w-full">
                <x-input-error :messages="$errors->get('adjunto')" class="mt-2" />
            </div>

            <div class="flex gap-3">
                <x-primary-button>Guardar</x-primary-button>
                <a href="{{ route('oficios.index') }}" class="px-4 py-2 text-sm text-gray-700 underline">Cancelar</a>
            </div>
        </form>
    </div>
</x-app-layout>
