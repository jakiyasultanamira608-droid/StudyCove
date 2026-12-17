<x-auth-card title="Teach on StudyCove" subtitle="Share what you know with students across Bangladesh. Every instructor is reviewed by our team.">
    <ol class="list-unstyled small mb-4">
        @foreach ([
            'Send your email below.',
            'An administrator reviews your request.',
            'If approved, you get an email with a link and a 6-digit code.',
            'Fill in your application and upload your CV.',
            'Once your application is approved, you choose a password and start teaching.',
        ] as $index => $step)
            <li class="d-flex gap-2 mb-2">
                <span class="step-number flex-shrink-0" style="width: 1.5rem; height: 1.5rem; font-size: 0.75rem;">{{ $index + 1 }}</span>
                <span class="text-body-secondary">{{ $step }}</span>
            </li>
        @endforeach
    </ol>

    <form method="POST" action="{{ route('instructor.apply.store') }}" novalidate>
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

        <button type="submit" class="btn btn-primary w-100">Request to teach</button>
    </form>

    <x-slot:footer>
        Already have an invitation code? <a href="{{ route('instructor.code') }}" class="text-link-arrow">Enter it here</a>
    </x-slot:footer>
</x-auth-card>
