<x-app-layout>
    <x-slot name="header">
        <h1>{{ $tipo === 'emitido' ? 'Nuevo oficio emitido' : 'Nuevo oficio recibido' }}</h1>
    </x-slot>

    <x-card class="max-w-3xl">
        <form method="POST" action="{{ route('oficios.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <input type="hidden" name="tipo" value="{{ $tipo }}">

            <x-required-note class="!mb-0" />

            @if ($tipo === 'emitido')
                <p class="flex items-start gap-2 rounded-lg border border-brand-teal/30 bg-brand-mint/15 p-3 text-sm text-brand-green">
                    <x-icon name="check" class="mt-0.5 h-5 w-5 text-brand-teal" />
                    El folio se asigna automáticamente al guardar.
                </p>
            @endif

            @if ($jefatura)
                <div>
                    <x-input-label for="estacion_id" value="Estación (vacío = Zona)" />
                    <x-select-input id="estacion_id" name="estacion_id" class="mt-1 block w-full">
                        <option value="">Zona</option>
                        @foreach ($estaciones as $e)
                            <option value="{{ $e->id }}" @selected(old('estacion_id') == $e->id)>{{ $e->nombre }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('estacion_id')" class="mt-2" />
                </div>
            @endif

            @if ($tipo === 'recibido')
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <x-input-label for="numero_externo" value="Número de oficio recibido" required />
                        <x-text-input id="numero_externo" name="numero_externo" class="mt-1 block w-full" :value="old('numero_externo')" required />
                        <x-input-error :messages="$errors->get('numero_externo')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="fecha_recepcion" value="Fecha de recepción" />
                        <x-text-input id="fecha_recepcion" type="date" name="fecha_recepcion" class="mt-1 block w-full" :value="old('fecha_recepcion')" />
                        <x-input-error :messages="$errors->get('fecha_recepcion')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="remitente" value="Remitente" required />
                    <x-text-input id="remitente" name="remitente" class="mt-1 block w-full" :value="old('remitente')" required />
                    <x-input-error :messages="$errors->get('remitente')" class="mt-2" />
                </div>
            @else
                <div>
                    <x-input-label for="destinatario" value="Destinatario" required />
                    <x-text-input id="destinatario" name="destinatario" class="mt-1 block w-full" :value="old('destinatario')" required />
                    <x-input-error :messages="$errors->get('destinatario')" class="mt-2" />
                </div>
            @endif

            <div>
                <x-input-label for="asunto" value="Asunto" required />
                <x-text-input id="asunto" name="asunto" class="mt-1 block w-full" :value="old('asunto')" required />
                <x-input-error :messages="$errors->get('asunto')" class="mt-2" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="fecha_oficio" value="Fecha del oficio" required />
                    <x-text-input id="fecha_oficio" type="date" name="fecha_oficio" class="mt-1 block w-full" :value="old('fecha_oficio', now()->toDateString())" required />
                    <x-input-error :messages="$errors->get('fecha_oficio')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="fecha_limite" value="Fecha límite de respuesta (opcional)" />
                    <x-text-input id="fecha_limite" type="date" name="fecha_limite" class="mt-1 block w-full" :value="old('fecha_limite')" />
                    <x-input-error :messages="$errors->get('fecha_limite')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="adjunto" value="Archivo (PDF, Word o imagen, máx. 15 MB)" />
                <input id="adjunto" type="file" name="adjunto" class="mt-1 block w-full text-sm text-gray-800 file:mr-3 file:min-h-[44px] file:rounded-lg file:border file:border-brand-teal file:bg-white file:px-4 file:text-sm file:font-semibold file:text-brand-green hover:file:bg-brand-mist">
                <x-input-error :messages="$errors->get('adjunto')" class="mt-2" />
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button :href="route('oficios.index')">Cancelar</x-secondary-button>
                <x-primary-button>Guardar</x-primary-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
