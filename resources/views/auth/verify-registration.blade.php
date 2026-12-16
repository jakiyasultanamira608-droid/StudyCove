<x-auth-card title="Check your email" :subtitle="'Enter the 6-digit code we sent to '.$email.'. It expires in '.$codeLifetime.' minutes.'">
    <form method="POST" action="{{ route('register.verify.store') }}" novalidate>
        @csrf

        <div class="mb-4">
            <label for="code" class="form-label visually-hidden">Verification code</label>
            <input type="text" id="code" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6"
                   class="form-control otp-input @error('code') is-invalid @enderror"
                   autocomplete="one-time-code" placeholder="000000" required autofocus>
            @error('code')
                <div class="invalid-feedback text-center">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100">Verify and create account</button>
    </form>

    <form method="POST" action="{{ route('register.resend') }}" class="text-center mt-4">
        @csrf
        <span class="text-body-secondary small">Didn't get it?</span>
        <button type="submit" class="btn btn-link btn-sm p-0 align-baseline text-link-arrow"
                id="resend-button" data-wait="{{ $resendIn }}" @disabled($resendIn > 0)>
            Send a new code<span id="resend-timer">{{ $resendIn > 0 ? ' in '.$resendIn.'s' : '' }}</span>
        </button>
    </form>

    <x-slot:footer>
        Wrong email? <a href="{{ route('register') }}" class="text-link-arrow">Start again</a>
    </x-slot:footer>
</x-auth-card>

@push('scripts')
    <script>
        (() => {
            const button = document.getElementById('resend-button');
            const timer = document.getElementById('resend-timer');
            let secondsLeft = Number(button.dataset.wait);

            if (secondsLeft <= 0) {
                return;
            }

            const tick = setInterval(() => {
                secondsLeft -= 1;
                if (secondsLeft <= 0) {
                    clearInterval(tick);
                    button.disabled = false;
                    timer.textContent = '';
                    return;
                }
                timer.textContent = ` in ${secondsLeft}s`;
            }, 1000);
        })();
    </script>
@endpush
