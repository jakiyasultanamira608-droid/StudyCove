<x-auth-card title="Reset your password" subtitle="Enter your email and we will send you a link to choose a new password.">
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   autocomplete="email" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Email me a reset link</button>
    </form>

    <x-slot:footer>
        Remembered it? <a href="{{ route('login') }}" class="text-link-arrow">Back to sign in</a>
    </x-slot:footer>
</x-auth-card>
