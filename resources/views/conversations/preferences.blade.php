<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Email preferences</title></head>
<body style="font:1rem/1.5 system-ui,sans-serif;max-width:36rem;margin:3rem auto;padding:1rem">
<h1>Email preferences</h1><p>{{ $message->email }}</p>
@if($message->unsubscribed_at)<p>This address is unsubscribed.</p>
@else<p>You can stop receiving email from this workspace.</p><p><a href="{{ route('sendportal.subscriptions.unsubscribe', $message->hash) }}">Unsubscribe</a></p>@endif
</body></html>
