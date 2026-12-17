<x-mail::message>
# You're invited to teach

Good news! Your request to teach on {{ config('app.name') }} has been approved. The next step is to send us your application.

Open the link below and enter this code:

<x-mail::panel>
<div style="font-size: 28px; font-weight: 700; letter-spacing: 8px; text-align: center;">{{ $code }}</div>
</x-mail::panel>

<x-mail::button :url="$invitationUrl" color="success">
Start my application
</x-mail::button>

The link and code expire on {{ $expiresAt->timezone(config('app.timezone'))->format('j F Y, g:i A') }} and can be used only once.

If you did not ask to teach on {{ config('app.name') }}, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
