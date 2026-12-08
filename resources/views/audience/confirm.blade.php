<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Confirm subscription</title>
<style>body{font-family:system-ui,sans-serif;max-width:38rem;margin:5rem auto;padding:0 1.5rem;color:#273142}button{background:#3563a9;color:#fff;border:0;border-radius:.25rem;padding:.8rem 1.3rem}</style></head>
<body><h1>Confirm subscription</h1><p>Confirm that you want to receive email updates from {{ $form->from_name }}.</p>
<form method="post" action="{{ route('audience.public.confirm.submit', $token) }}">@csrf<button type="submit">Confirm subscription</button></form></body></html>
