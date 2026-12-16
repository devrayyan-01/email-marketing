@extends('sendportal::layouts.app')
@section('title', __('Template builder'))
@section('heading', __('Template builder'))

@push('css')
<link rel="stylesheet" href="{{ asset('vendor/email-editor/grapes.min.css') }}">
<link rel="stylesheet" href="{{ asset('workbench/template-builder.css') }}">
@endpush

@section('content')
@php
    $useWelcome = !$template && request('starter') === 'welcome';
    $welcomeHtml = '<div style="padding:32px;font-family:Arial,sans-serif;color:#232132"><h1>Welcome to our newsletter</h1><p>Thanks for joining us. Here is what is new this month.</p><p>{{content}}</p></div>';
@endphp
<form class="template-builder" id="template-builder" method="post" action="{{ $template ? route('sendportal.templates.update', $template->id) : route('sendportal.templates.store') }}" data-upload="{{ route('editor.assets.upload') }}">
    @csrf
    @if($template) @method('PUT') @endif
    <div class="tb-toolbar">
        <label class="tb-name">Template name<input class="form-control" name="name" required maxlength="255" placeholder="Untitled template" value="{{ old('name', $template->name ?? ($useWelcome ? 'Welcome email' : '')) }}"></label>
        <div class="tb-group" aria-label="Edit history">
            @foreach(['undo'=>'Undo', 'redo'=>'Redo'] as $icon=>$label)
                <button type="button" class="tb-icon" data-command="{{ $icon }}" aria-label="{{ $label }}" title="{{ $label }}" disabled><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></button>
            @endforeach
        </div>
        <div class="tb-group tb-devices" role="group" aria-label="Canvas width">
            @foreach(['Desktop'=>'desktop','Tablet'=>'tablet-alt','Phone'=>'mobile-alt'] as $device=>$icon)
                <button type="button" class="tb-icon" data-device="{{ $device }}" aria-label="{{ $device }}" title="{{ $device }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></button>
            @endforeach
        </div>
        <button type="button" class="btn btn-light" data-preview aria-pressed="false">Preview</button>
        <button type="submit" class="btn btn-primary">Save template</button>
    </div>
    <div class="tb-panels">
        <aside class="tb-library" aria-label="Block library">
            <label for="tb-search">Elements</label>
            <input id="tb-search" type="search" class="form-control" placeholder="Search blocks">
            <div id="tb-blocks" inert aria-busy="true"></div><p data-no-blocks hidden>No matching blocks.</p>
        </aside>
        <div class="tb-stage">
            <div id="gjs" aria-label="Email canvas"></div>
            <iframe hidden sandbox referrerpolicy="no-referrer" title="Email preview" class="tb-preview"></iframe>
        </div>
        <aside class="tb-inspector" aria-label="Block settings">
            <h2 data-inspector-title>Block settings</h2>
            <p data-selection-hint>Select a block to edit its settings.</p>
            <fieldset disabled>
                <label data-image-field hidden>Image URL<input type="url" class="form-control" data-attribute="src" placeholder="https://"></label>
                <label data-image-field hidden>Image description<input class="form-control" data-attribute="alt"></label>
                <label data-image-field hidden>Upload image<input type="file" accept="image/png,image/jpeg,image/gif,image/webp" data-image-upload></label>
                <label data-link-field hidden>Link URL<input type="text" class="form-control" data-attribute="href" placeholder="https://"></label>
                <label data-link-field hidden>Signup page<select class="form-control" data-signup-link>
                    <option value="">Custom link</option>
                    @foreach($signupForms as $signup)
                        <option value="{{ route('audience.public.show', $signup->public_id) }}">{{ $signup->name }}</option>
                    @endforeach
                </select></label>
                @include('workbench.animation-fields')
                <label>Text color<input class="form-control" type="color" data-style="color"></label>
                <label>Background<input class="form-control" type="color" data-style="background-color"></label>
                <label>Corner radius<input class="form-control" data-style="border-radius" placeholder="0px"></label>
                <label>Width<input class="form-control" data-style="width" placeholder="Auto"></label>
                <label>Alignment<select class="form-control" data-style="text-align"><option value="">Default</option><option>left</option><option>center</option><option>right</option></select></label>
                <label>Padding<input class="form-control" data-style="padding" placeholder="0px"></label>
                <label>Text size<input class="form-control" data-style="font-size" placeholder="16px"></label>
            </fieldset>
            <p role="status" data-editor-status></p>
        </aside>
    </div>
    <template id="tb-motion">{{ file_get_contents(public_path('workbench/block-motion.css')) }}</template>
    <textarea name="content" id="tb-source" hidden>{{ old('content', $template->content ?? ($useWelcome ? $welcomeHtml : '')) }}</textarea>
</form>
@endsection
@push('js')
<script defer src="{{ asset('vendor/email-editor/grapes.min.js') }}"></script>
<script defer src="{{ asset('vendor/email-editor/newsletter.min.js') }}"></script>
<script defer src="{{ asset('workbench/template-builder.js') }}"></script>
@endpush
