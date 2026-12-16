<x-auth-card title="Create your account" subtitle="Join as a student. We will email you a code to confirm your address.">
    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="full_name" class="form-label">Full name</label>
            <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}"
                   class="form-control @error('full_name') is-invalid @enderror"
                   autocomplete="name" required autofocus>
            @error('full_name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   autocomplete="email" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   autocomplete="new-password" required>
            <div class="form-text">At least 8 characters.</div>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="form-control" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Send verification code</button>
    </form>

    <x-slot:footer>
        Already have an account? <a href="{{ route('login') }}" class="text-link-arrow">Sign in</a>
    </x-slot:footer>
</x-auth-card>
