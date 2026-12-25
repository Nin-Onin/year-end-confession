<x-layout title="Log in">
    <x-sheet class="centered">
        <h1>Log in</h1>

        <form method="post" action="/admin/login" class="mt-5">
            @csrf

            <label for="email" class="font-bold">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ $email }}"
                autocomplete="username"
                aria-describedby="login-error"
                class="box mb-4 mt-1"
            >

            <label for="password" class="font-bold">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                aria-describedby="login-error"
                class="box mt-1"
                @if ($error) aria-invalid="true" autofocus @endif
            >
            <p id="login-error" class="error" role="alert">{{ $error }}</p>

            <div class="mt-6 text-center">
                <button type="submit" class="button button-main phone:w-full">Log in</button>
            </div>
        </form>
    </x-sheet>
</x-layout>
