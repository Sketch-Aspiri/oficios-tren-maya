<x-app-layout>
    <x-slot name="header">
        <h1>Mi perfil</h1>
    </x-slot>

    <div class="space-y-4">
        <x-card class="max-w-2xl">
            @include('profile.partials.update-profile-information-form')
        </x-card>

        <x-card class="max-w-2xl">
            @include('profile.partials.update-password-form')
        </x-card>
    </div>
</x-app-layout>
