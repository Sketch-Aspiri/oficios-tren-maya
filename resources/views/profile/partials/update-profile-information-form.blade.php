<section>
    <header>
        <h2 class="text-lg font-semibold text-brand-green">Datos de la cuenta</h2>
        <p class="mt-1 text-sm text-gray-600">Tu nombre y correo. La cuenta se administra desde el portal.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')
        <x-required-note class="!mb-0" />

        <div>
            <x-input-label for="name" value="Nombre" required />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Correo" required />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-2 text-sm text-gray-800">
                    Tu correo no está verificado.
                    <x-text-link form="send-verification" type="submit">Reenviar el correo de verificación</x-text-link>
                </p>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Guardar</x-primary-button>
        </div>
    </form>
</section>
