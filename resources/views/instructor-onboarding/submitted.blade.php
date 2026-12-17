<x-auth-card title="Application sent">
    <div class="text-center">
        <span class="mb-3" style="width: 3.5rem; height: 3.5rem; font-size: 1.75rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: var(--sc-green-soft); color: var(--sc-green-dark);">
            <i class="bi bi-check-lg"></i>
        </span>
        <p class="mb-2">Thank you! Your application is now waiting for approval.</p>
        <p class="text-body-secondary mb-4">
            We will email <strong class="text-body">{{ $email }}</strong> when an administrator has reviewed it.
            If you are approved, the email will include a link to choose your password.
        </p>
        <a href="{{ route('home') }}" class="btn btn-light">Back to home</a>
    </div>
</x-auth-card>
