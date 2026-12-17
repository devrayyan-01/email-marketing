<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('sendportal::layouts.partials.favicons')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $form->headline }}</title>
    <script src="{{ asset('workbench/appearance.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('workbench/shell.css') }}">
    <link rel="stylesheet" href="{{ asset('workbench/surfaces.css') }}">
</head>
<body>
@include('workbench.public-header', ['heading' => $form->headline, 'headingId' => 'subscribe-title'])
<main class="wb-auth wb-public">
    <section class="card wb-auth__panel" aria-labelledby="subscribe-title">
        <p class="wb-public__sender">{{ $form->from_name }}</p>

        <p>{{ $form->description }}</p>
        @if($errors->any())<p class="wb-public__error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('audience.public.subscribe', $form->public_id) }}">
            @csrf
            @if(is_string($ref = request()->query('signup_ref')) && strlen($ref) <= 1024)
                <input type="hidden" name="signup_ref" value="{{ $ref }}">
            @endif
            <div class="form-group"><label for="email">Email</label><input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></div>
            <div class="form-group"><label for="first_name">First name</label><input id="first_name" class="form-control" type="text" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name"></div>
            <div class="form-group"><label for="last_name">Last name</label><input id="last_name" class="form-control" type="text" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name"></div>
            <label class="wb-public__consent"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ $form->consent_text }}</span></label>
            <button type="submit" class="btn btn-primary btn-block">Subscribe</button>
        </form>
    </section>
</main>
</body>
</html>
