<x-layout title="Log in">
    <div class="sides">
        <h1>Log in</h1>

        <form method="post" action="/admin/login" class="slip">
            @csrf

            <x-slip-box label="Email" is-field>
                <x-slot:content>
                    <input type="email" name="email" value="{{ $email }}" autocomplete="username" aria-describedby="login-error">
                </x-slot>
            </x-slip-box>

            <x-slip-box label="Password" is-field>
                <x-slot:content>
                    <input type="password" name="password" autocomplete="current-password" aria-describedby="login-error" @if ($error) aria-invalid="true" autofocus @endif>
                </x-slot>

                <p id="login-error" class="error" role="alert">{{ $error }}</p>
            </x-slip-box>

            <button type="submit" class="button button-main">Log in</button>
        </form>
    </div>
</x-layout>
