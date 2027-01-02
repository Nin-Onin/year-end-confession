<x-layout title="Log in">
    <div class="leaves">
        <div class="leaf">
            <div class="panel">
                <h1>Only Onin has the key.</h1>
                <p class="lead">Looking for the other side? <a href="/">Knock here</a> and say it to me.</p>
            </div>
        </div>

        <div class="leaf">
            <form method="post" action="/admin/login" class="panel">
                @csrf

                <div class="note is-taped">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ $email }}" autocomplete="username" aria-describedby="login-error">

                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" aria-describedby="login-error" @if ($error) aria-invalid="true" autofocus @endif>

                    <p id="login-error" class="error" role="alert">{{ $error }}</p>
                </div>

                <button type="submit" class="button button-main">Unlock</button>
            </form>
        </div>
    </div>
</x-layout>
