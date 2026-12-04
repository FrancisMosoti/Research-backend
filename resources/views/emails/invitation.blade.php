<p>Hello {{ $invitation->name }},</p>

<p>You have been invited to join {{ config('app.name') }}.</p>

<p>
    <a href="{{ $acceptUrl }}">Continue with your invitation</a>
</p>

<p>This invitation link is for {{ $invitation->email }}.</p>
