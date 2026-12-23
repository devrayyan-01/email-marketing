<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Email preferences</title>
<style>body{font:1rem/1.5 system-ui,sans-serif;max-width:36rem;margin:3rem auto;padding:1rem;color:#20232b}fieldset{border:1px solid #ccd0d8;border-radius:1rem;padding:1.25rem;margin:1.5rem 0}label{display:block;margin:1rem 0}button{padding:.7rem 1.2rem;border:0;border-radius:.5rem;background:#20232b;color:white;cursor:pointer}.notice{padding:1rem;border-radius:.5rem;background:#edf5ee}</style></head>
<body><h1>Email preferences</h1><p>{{ $message->email }}</p>
@if(session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@if($message->unsubscribed_at)<p>This address is globally unsubscribed. Category choices cannot restore its subscription.</p>@endif
<form method="post" action="{{ route('conversations.preferences.save', $message->hash) }}">@csrf
<fieldset><legend>Choose what you receive</legend>
<label><input type="hidden" name="newsletter_enabled" value="0"><input type="checkbox" name="newsletter_enabled" value="1" @checked($settings->newsletter_enabled ?? true)> Newsletters</label>
<label><input type="hidden" name="follow_up_enabled" value="0"><input type="checkbox" name="follow_up_enabled" value="1" @checked($settings->follow_up_enabled ?? true)> Automated follow-ups</label>
</fieldset><button type="submit">Save preferences</button></form>
<p>These choices apply only to messages from this workspace. They do not change consent or a global unsubscribe.</p>
@unless($message->unsubscribed_at)<p><a href="{{ route('sendportal.subscriptions.unsubscribe', $message->hash) }}">Unsubscribe from all email</a></p>@endunless
</body></html>
