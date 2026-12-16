<x-mail::message>
# Verify your email

Hello {{ $fullName }},

Use this code to finish creating your {{ config('app.name') }} account:

<x-mail::panel>
<div style="font-size: 28px; font-weight: 700; letter-spacing: 8px; text-align: center;">{{ $code }}</div>
</x-mail::panel>

The code expires in {{ $lifetimeMinutes }} minutes. If you did not try to register, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
