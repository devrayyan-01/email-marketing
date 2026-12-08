<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $form->headline }}</title>
<style>body{font-family:system-ui,sans-serif;max-width:38rem;margin:5rem auto;padding:0 1.5rem;color:#273142}label{display:block;margin:1rem 0 .4rem}input[type=email],input[type=text]{box-sizing:border-box;width:100%;padding:.75rem;border:1px solid #bbc3ce;border-radius:.25rem}button{background:#3563a9;color:#fff;border:0;border-radius:.25rem;padding:.8rem 1.3rem;margin-top:1rem}.error{color:#a73535}</style></head>
<body><h1>{{ $form->headline }}</h1><p>{{ $form->description }}</p>
@if($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('audience.public.subscribe', $form->public_id) }}">@csrf
<label for="email">Email</label><input id="email" type="email" name="email" required>
<label for="first_name">First name</label><input id="first_name" type="text" name="first_name">
<label for="last_name">Last name</label><input id="last_name" type="text" name="last_name">
<label><input type="checkbox" name="consent" value="1" required> {{ $form->consent_text }}</label>
<button type="submit">Subscribe</button></form></body></html>
