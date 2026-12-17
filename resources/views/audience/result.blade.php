<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('sendportal::layouts.partials.favicons')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscription</title>
    <script src="{{ asset('workbench/appearance.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('workbench/shell.css') }}">
    <link rel="stylesheet" href="{{ asset('workbench/surfaces.css') }}">
</head>
<body>
@include('workbench.public-header', ['heading' => __('Subscription'), 'headingId' => 'result-title'])
<main class="wb-auth wb-public">
    <section class="card wb-auth__panel" aria-labelledby="result-title">

        <p role="status">{{ $message }}</p>
    </section>
</main>
</body>
</html>
