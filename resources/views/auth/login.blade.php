<x-guest-layout>
    <section class="auth-card login-card" aria-labelledby="login-heading">
        <div class="auth-card-brand" aria-hidden="true">
            <span></span><x-application-logo /><span></span>
        </div>
        <header class="auth-card-heading">
            <h1 id="login-heading">Welcome Back!</h1>
            <p>Sign in to your account</p>
        </header>

        <x-auth-session-status class="auth-session-status" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="auth-form">
            @csrf
            <div class="auth-field">
                <label for="email">Email</label>
                <div class="auth-input-wrap">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" required autofocus autocomplete="username">
                </div>
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <div class="auth-input-wrap">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 5v2"/></svg>
                    <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <div class="auth-form-options">
                <label class="auth-remember" for="remember_me">
                    <input id="remember_me" type="checkbox" name="remember">
                    <span>Remember me</span>
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">Forgot your password?</a>
                @endif
            </div>

            <button class="auth-submit" type="submit">Log In <span aria-hidden="true">→</span></button>
            <p class="auth-register-prompt">Don't have an account? <a href="{{ route('register') }}">Register</a></p>
        </form>
    </section>
</x-guest-layout>
