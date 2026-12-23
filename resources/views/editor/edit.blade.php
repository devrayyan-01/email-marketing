@extends('sendportal::layouts.app')

@section('title', __('Design campaign'))
@section('heading', __('Design campaign'))

@push('css')
    <link href="{{ asset('vendor/email-editor/grapes.min.css') }}" rel="stylesheet">
    <style>
        #gjs {
            min-height:65vh;
            border:1px solid var(--ui-line);
            border-radius:var(--wb-radius);
            overflow:clip;
            --gjs-primary-color:var(--ui-surface);
            --gjs-secondary-color:var(--ui-text);
            --gjs-tertiary-color:var(--ui-raised);
            --gjs-quaternary-color:var(--ui-ink);
            --gjs-main-font:Inter,system-ui,sans-serif;
        }
        .editor-help { max-width: 58rem; }
    </style>
@endpush

@section('content')
    <div class="mb-3 d-flex flex-wrap wb-editor-actions"><a class="btn btn-light" href="{{ route('editor.index') }}">← All draft designs</a> <a class="btn btn-light" href="{{ route('sendportal.campaigns.preview', $campaign->id) }}">Campaign preview and sending</a></div>
    <div class="wb-editor-layout">
    <section class="wb-editor-canvas" aria-label="Campaign design">
    <h3>{{ $campaign->name }}</h3>
    @if ($campaign->draft && $role !== 'reviewer')
        <form id="design-form" method="post" action="{{ route('editor.campaigns.save', $campaign->id) }}" class="mb-3">
            @csrf
            <input type="hidden" name="version" value="{{ $version->version ?? 0 }}">
            <input type="hidden" name="design_json" id="design-json">
            <input type="hidden" name="html" id="design-html">
            <button type="submit" class="btn btn-primary">Save design</button>
            <span class="text-muted ml-2">Version {{ $version->version ?? 0 }}</span>
        </form>
        <div id="gjs"></div>
    @else
        <div class="card mb-3"><div class="card-body">
            <iframe title="Campaign design preview" sandbox="" style="width:100%;height:65vh;border:0" srcdoc="{{ $version->rendered_html ?? $campaign->content }}"></iframe>
        </div></div>
    @endif

    </section>
    <aside class="wb-editor-review" aria-label="Campaign review"><h4>Review</h4>
        @if($campaign->draft && auth()->user()->ownsCurrentWorkspace())
            @include('workbench.reviewer-button')
        @endif
        <p>Approval: <strong>{{ $review ? ($reviewCurrent ? ucfirst($review->status) : 'Outdated review') : 'Not requested' }}</strong>@if ($reviewRequired) · Required before sending @endif</p>
        @if ($review && $review->note) <p>Reviewer note: {{ $review->note }}</p> @endif
        @if ($campaign->draft && $version && $role !== 'reviewer')
            <form method="post" action="{{ route('editor.reviews.request', $campaign->id) }}" class="mb-3">@csrf <button class="btn btn-outline-primary" type="submit">Request review of saved version</button></form>
        @endif
        @if ($campaign->draft && $reviewCurrent && $review && $review->status === 'requested' && $canReview && (int) $version->created_by !== (int) auth()->id() && (int) $review->requested_by !== (int) auth()->id())
            @if (\App\Http\Controllers\AutomationController::allowed(auth()->user()))
            <form method="post" action="{{ route('editor.reviews.approve', $campaign->id) }}" class="mb-2">@csrf <label for="approve-note">Review note (optional)</label><input id="approve-note" class="form-control mb-2" name="note" maxlength="1000"><button class="btn btn-success" type="submit">Approve current version</button></form>
            @endif
            <form method="post" action="{{ route('editor.reviews.reject', $campaign->id) }}">@csrf <label for="change-note">Reason for changes</label><input id="change-note" class="form-control mb-2" name="note" maxlength="1000"><button class="btn btn-outline-danger" type="submit">Request changes</button></form>
        @endif
    </aside>
    </div>
@endsection

@if ($campaign->draft && $role !== 'reviewer')
@push('js')
    <script src="{{ asset('vendor/email-editor/grapes.min.js') }}"></script>
    <script src="{{ asset('vendor/email-editor/newsletter.min.js') }}"></script>
    <script>
        const editor = grapesjs.init({
            container: '#gjs',
            height: '65vh',
            storageManager: false,
            plugins: ['grapesjs-preset-newsletter'],
            assetManager: {
                upload: @json(route('editor.assets.upload')),
                uploadName: 'files',
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()) },
            },
            components: @json($version ? '' : ($campaign->content ?: '<div style="font-family:Arial,sans-serif;padding:32px"><h1>Write your headline</h1><p>Start your message here.</p></div>')),
        });
        @if ($version)
            editor.loadProjectData(JSON.parse(@json($version->design_json)));
        @endif
        editor.on('load', () => {
            editor.on('update', () => document.dispatchEvent(new Event('workspace:design-edited')));
        });
        document.querySelector('#design-form').addEventListener('submit', event => {
            document.querySelector('#design-json').value = JSON.stringify(editor.getProjectData());
            document.querySelector('#design-html').value = editor.runCommand('gjs-get-inlined-html') || editor.getHtml();
        });
    </script>
@endpush
@endif
