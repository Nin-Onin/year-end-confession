<x-layout title="Log in">
    <h1>Log in</h1>

    <form method="post" action="/admin/login">
        @csrf

        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            value="{{ $email }}"
            autocomplete="username"
            aria-describedby="login-error"
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            autocomplete="current-password"
            aria-describedby="login-error"
            @if ($error) aria-invalid="true" autofocus @endif
        >
        <p id="login-error" class="error" role="alert">{{ $error }}</p>

        <button type="submit">Log in</button>
    </form>
</x-layout>
