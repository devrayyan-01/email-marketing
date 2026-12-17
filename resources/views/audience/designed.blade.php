<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('sendportal::layouts.partials.favicons')
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $form->headline }}</title>
    <link rel="stylesheet" href="{{ asset('workbench/signup.css') }}">
    <link rel="stylesheet" href="{{ asset('workbench/block-motion.css') }}">
</head>
<body class="signup-canvas" style="--signup-accent:{{ $design['accent'] }};--signup-bg:{{ $design['background'] }};--signup-ink:{{ $ink }}">
<main class="signup-sheet">
    @foreach($design['blocks'] as $block)
        <div class="signup-block" style="text-align:{{ $block['align'] }}" data-wb-motion="{{ $block['motion'] ?? '' }}"
            data-wb-speed="{{ $block['speed'] ?? '' }}" data-wb-delay="{{ $block['delay'] ?? '' }}">
            @switch($block['type'])
                @case('intro')
                    <strong>{{ $form->from_name }}</strong>
                    <h1>{{ $form->headline }}</h1>
                    <p>{{ $form->description }}</p>
                    @break
                @case('heading') <h2>{{ $block['text'] ?? '' }}</h2> @break
                @case('text') <p>{{ $block['text'] ?? '' }}</p> @break
                @case('image') <img src="{{ $block['text'] }}" alt="" referrerpolicy="no-referrer"> @break
                @case('divider') <hr> @break
                @case('fields')
                    <form class="signup-fields" method="post" action="{{ route('audience.public.subscribe', $form->public_id) }}">
                        @csrf
                        @if(is_string($ref = request()->query('signup_ref')) && strlen($ref) <= 1024)
                            <input type="hidden" name="signup_ref" value="{{ $ref }}">
                        @endif
                        @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
                        <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
                        <label>First name<input name="first_name" value="{{ old('first_name') }}" autocomplete="given-name"></label>
                        <label>Last name<input name="last_name" value="{{ old('last_name') }}" autocomplete="family-name"></label>
                        <label class="signup-consent"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))><span>{{ $form->consent_text }}</span></label>
                        <button type="submit">{{ $design['button'] }}</button>
                    </form>
                    @break
            @endswitch
        </div>
    @endforeach
</main>
</body>
</html>
