<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1>Avisos</h1>
            @if ($avisos->contains(fn ($a) => $a->read_at === null))
                <form method="POST" action="{{ route('avisos.leer-todos') }}">@csrf
                    <x-secondary-button type="submit">Marcar todos como leídos</x-secondary-button>
                </form>
            @endif
        </div>
    </x-slot>

    @if ($avisos->isEmpty())
        <x-card><x-empty-state icon="bell" title="No tienes avisos." description="Aquí aparecerán los oficios que te turnen y los que estén por vencer." /></x-card>
    @else
        <ul class="max-w-3xl space-y-2">
            @foreach ($avisos as $a)
                <li>
                    <a href="{{ route('avisos.abrir', $a->id) }}" class="block rounded-xl border border-brand-green/10 bg-white p-4 shadow-sm transition hover:bg-brand-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal {{ $a->read_at ? 'text-gray-600' : 'border-l-4 border-l-brand-teal font-semibold text-gray-900' }}">
                        {{ $a->data['mensaje'] ?? 'Aviso' }}
                        @unless ($a->read_at)<span class="sr-only"> (sin leer)</span>@endunless
                        <span class="mt-1 block text-xs font-normal text-gray-600">{{ $a->created_at->timezone('America/Cancun')->format('d/m/Y H:i') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        {{ $avisos->links() }}
    @endif
</x-app-layout>
