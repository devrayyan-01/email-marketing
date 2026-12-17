<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('sendportal::layouts.partials.favicons')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirm subscription</title>
    <script src="{{ asset('workbench/appearance.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('workbench/shell.css') }}">
    <link rel="stylesheet" href="{{ asset('workbench/surfaces.css') }}">
</head>
<body>
@include('workbench.public-header', ['heading' => __('Confirm subscription'), 'headingId' => 'confirm-title'])
<main class="wb-auth wb-public">
    <section class="card wb-auth__panel" aria-labelledby="confirm-title">
        <p class="wb-public__sender">{{ $form->from_name }}</p>

        <p>Confirm that you want to receive email updates from {{ $form->from_name }}.</p>
        <form method="post" action="{{ route('audience.public.confirm.submit', $token) }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-block">Confirm subscription</button>
        </form>
    </section>
</main>
</body>
</html>
