<x-auth-card title="Enter your invitation code"
             :subtitle="$email ? 'Enter the 6-digit code from the invitation we sent to '.$email.'.' : 'Enter the email you requested with and the 6-digit code from your invitation.'">
    <form method="POST" action="{{ $action }}" novalidate>
        @csrf

        @unless ($email)
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       autocomplete="email" required autofocus>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        @endunless

        <div class="mb-4">
            <label for="code" class="form-label {{ $email ? 'visually-hidden' : '' }}">Invitation code</label>
            <input type="text" id="code" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6"
                   class="form-control otp-input @error('code') is-invalid @enderror"
                   autocomplete="one-time-code" placeholder="000000" required @if ($email) autofocus @endif>
            @error('code')
                <div class="invalid-feedback text-center">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Continue to application</button>
    </form>

    <x-slot:footer>
        No invitation yet? <a href="{{ route('instructor.apply') }}" class="text-link-arrow">Request to teach</a>
    </x-slot:footer>
</x-auth-card>
