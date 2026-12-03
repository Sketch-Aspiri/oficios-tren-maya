{{-- Fondo oscurecido del menú móvil --}}
<div x-cloak x-show="menuOpen" x-on:click="closeMenu" class="fixed inset-0 z-30 bg-brand-green-dark/60 lg:hidden" aria-hidden="true"></div>

<aside x-cloak id="menu-principal" x-ref="menu" x-on:keydown.escape="closeMenu"
    class="fixed inset-y-0 left-0 z-40 flex w-64 transform flex-col border-r border-brand-green/10 bg-white text-gray-800 shadow-xl transition-transform duration-200 motion-reduce:transition-none lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0 lg:shadow-none"
    x-bind:class="panelClass"
    aria-label="{{ config('app.name') }}"
>
    <div class="flex items-center justify-between border-b border-brand-green/10 px-4 py-3">
        <a href="{{ config('ecosistema.portal_panel') ?: route('dashboard') }}" class="inline-flex rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal focus-visible:ring-offset-2">
            <x-application-logo class="h-16" />
        </a>
        <button type="button" x-on:click="closeMenu" x-ref="cerrarMenu" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-brand-green hover:bg-brand-mist focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-teal lg:hidden" aria-label="{{ __('common.nav.close_menu') }}">
            <x-icon name="close" />
        </button>
    </div>

    <div class="border-b border-brand-green/10 px-3 py-2">
        <x-ecosistema-selector class="flex w-full [&>a]:min-w-0 [&>a]:flex-1 [&>a]:justify-center [&>a]:gap-1 [&>a]:px-1.5 [&>a]:text-[0.8125rem]" />
    </div>

    <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-3" aria-label="{{ __('common.nav.main') }}">
        <x-nav-heading class="!pt-1">{{ __('common.nav.oficios_section') }}</x-nav-heading>
        <x-sidebar-link icon="mail" :href="route('oficios.index')" :active="request()->routeIs('oficios.index', 'oficios.show')">
            {{ __('common.nav.oficios') }}
        </x-sidebar-link>
        @can('create', \App\Models\Oficio::class)
            <x-sidebar-link icon="plus" :href="route('oficios.create', ['tipo' => 'emitido'])" :active="request()->routeIs('oficios.create') && request('tipo') !== 'recibido'">
                {{ __('common.nav.new_emitted') }}
            </x-sidebar-link>
            <x-sidebar-link icon="inbox" :href="route('oficios.create', ['tipo' => 'recibido'])" :active="request()->routeIs('oficios.create') && request('tipo') === 'recibido'">
                {{ __('common.nav.new_received') }}
            </x-sidebar-link>
        @endcan

        <x-sidebar-link icon="bell" :href="route('avisos.index')" :active="request()->routeIs('avisos.*')">
            <span class="flex w-full items-center justify-between gap-2">
                {{ __('common.nav.notifications') }}
                @if (($sinLeer = auth()->user()->unreadNotifications()->count()) > 0)
                    <span class="inline-flex min-w-[1.5rem] justify-center rounded-full bg-red-700 px-2 py-0.5 text-xs font-bold text-white">{{ $sinLeer }}</span>
                    <span class="sr-only">{{ __('common.nav.unread') }}</span>
                @endif
            </span>
        </x-sidebar-link>
    </nav>

    <div class="space-y-0.5 border-t border-brand-green/10 bg-brand-mist/60 px-3 py-3">
        <div class="flex items-center gap-3 px-3 pb-2">
            <x-user-avatar :user="auth()->user()" />
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-gray-900">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-gray-600">{{ auth()->user()->getRoleNames()->first() ?? auth()->user()->email }}</p>
            </div>
        </div>
        <x-theme-toggle class="pb-2" />
        <x-panel-accesibilidad variante="texto" class="px-3 pb-2"><x-theme-toggle class="!px-0" /></x-panel-accesibilidad>
        <x-sidebar-link icon="user" :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
            {{ __('common.nav.profile') }}
        </x-sidebar-link>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="group flex min-h-[44px] w-full items-center gap-3 rounded-lg px-3 text-left text-sm font-medium text-gray-700 hover:bg-white hover:text-red-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-teal">
                <x-icon name="logout" class="h-5 w-5 shrink-0 text-gray-600 group-hover:text-red-800" />
                {{ __('auth.logout') }}
            </button>
        </form>
    </div>
</aside>
