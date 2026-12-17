<x-mail::message>
# Welcome aboard, {{ $fullName }}!

Your instructor application has been approved. Choose a password to sign in and start creating courses.

<x-mail::button :url="$setPasswordUrl" color="success">
Choose my password
</x-mail::button>

This link expires in {{ $linkLifetimeMinutes }} minutes. If it expires, use **Forgot password?** on the sign-in page to get a new one.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
