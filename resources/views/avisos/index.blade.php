<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Avisos</h2>
            <form method="POST" action="{{ route('avisos.leer-todos') }}">@csrf
                <button class="text-sm underline">Marcar todos como leídos</button>
            </form>
        </div>
    </x-slot>

    <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-2">
        @forelse ($avisos as $a)
            <a href="{{ route('avisos.abrir', $a->id) }}" class="block bg-white p-4 rounded shadow-sm {{ $a->read_at ? 'text-gray-500' : 'font-semibold border-l-4 border-indigo-600' }}">
                {{ $a->data['mensaje'] ?? 'Aviso' }}
                <span class="block text-xs font-normal text-gray-500">{{ $a->created_at->format('d/m/Y H:i') }}</span>
            </a>
        @empty
            <p class="p-6 text-center text-gray-500">No tienes avisos.</p>
        @endforelse

        {{ $avisos->links() }}
    </div>
</x-app-layout>
