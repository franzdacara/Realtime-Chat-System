<x-layouts.app :title="'Register | Messenger Clone'">
    <main class="auth-shell">
        <section class="auth-card">
            <p class="auth-eyebrow">Realtime Chat System</p>
            <h1>Create account</h1>
            <p class="auth-subtitle">Join and start chatting in seconds.</p>

            <form method="POST" action="{{ url('/register') }}" class="auth-form">
                @csrf

                <label class="input-group">
                    <span>Name</span>
                    <input type="text" name="name" value="{{ old('name') }}" required autofocus>
                </label>

                <label class="input-group">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required>
                </label>

                <label class="input-group">
                    <span>Password</span>
                    <input type="password" name="password" required>
                </label>

                <label class="input-group">
                    <span>Confirm Password</span>
                    <input type="password" name="password_confirmation" required>
                </label>

                @if ($errors->any())
                    <div class="form-error">{{ $errors->first() }}</div>
                @endif

                <button type="submit" class="btn-primary">Create Account</button>
            </form>

            <p class="auth-footer">
                Already have an account?
                <a href="{{ url('/login') }}">Sign in</a>
            </p>
        </section>
    </main>
</x-layouts.app>
