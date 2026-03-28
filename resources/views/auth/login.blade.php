<x-layouts.app :title="'Login | Messenger Clone'">
    <main class="auth-shell">
        <section class="auth-card">
            <p class="auth-eyebrow">Realtime Chat System</p>
            <h1>Welcome back</h1>
            <p class="auth-subtitle">Sign in to continue your conversations.</p>

            <form method="POST" action="{{ url('/login') }}" class="auth-form">
                @csrf

                <label class="input-group">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus>
                </label>

                <label class="input-group">
                    <span>Password</span>
                    <input type="password" name="password" required>
                </label>

                <label class="checkbox-group">
                    <input type="checkbox" name="remember" value="1">
                    <span>Remember me</span>
                </label>

                @if ($errors->any())
                    <div class="form-error">{{ $errors->first() }}</div>
                @endif

                <button type="submit" class="btn-primary">Sign In</button>
            </form>

            <p class="auth-footer">
                New here?
                <a href="{{ url('/register') }}">Create your account</a>
            </p>
        </section>
    </main>
</x-layouts.app>
