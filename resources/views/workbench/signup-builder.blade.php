@extends('sendportal::layouts.app')
@section('title', 'Signup page builder')
@section('heading', 'Signup page builder')
@push('css')
@foreach(['template-builder','block-motion','signup'] as $sheet)
<link rel="stylesheet" href="{{ asset('workbench/'.$sheet.'.css') }}">
@endforeach
@endpush
@section('content')
@php($newsletter = request('starter') === 'newsletter')
<form class="template-builder signup-builder" method="post" action="{{ $record ? route('audience.forms.update', $record->id) : route('audience.forms.store') }}">
    @csrf
    @if($record) @method('PUT') @endif
    <input type="hidden" name="design" value="{{ old('design', $record->design ?? '') }}">
    <div class="tb-toolbar">
        <label class="tb-name">Internal name<input class="form-control" name="name" maxlength="120" value="{{ old('name', $record->name ?? ($newsletter ? 'Newsletter signup' : '')) }}" placeholder="Form name" required></label>
        <div class="tb-group" aria-label="Canvas width">
            @foreach(['Desktop'=>'desktop','Tablet'=>'tablet-alt','Phone'=>'mobile-alt'] as $device=>$icon)
                <button type="button" class="tb-icon" data-device="{{ $device }}" aria-label="{{ $device }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></button>
            @endforeach
        </div>
        <button type="button" class="btn btn-light" data-preview aria-pressed="false">Preview</button>
        <button class="btn btn-primary" type="submit">{{ $record ? 'Save changes' : 'Create form' }}</button>
    </div>
    <div class="tb-panels">
        <aside class="tb-library" aria-label="Page elements">
            <h2>Elements</h2>
            <div class="signup-tools">
                @foreach(['heading'=>'heading','text'=>'align-left','image'=>'image','divider'=>'minus'] as $type=>$icon)
                    <button draggable="true" type="button" data-new="{{ $type }}" aria-label="Add {{ $type }}"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i>{{ ucfirst($type) }}</button>
                @endforeach
            </div>
            <h2>Page</h2>
            <label>Background<input type="color" class="form-control" data-page="background"></label>
            <label>Button color<input type="color" class="form-control" data-page="accent"></label>
            <label>Button text<input class="form-control" data-page="button" maxlength="60" required></label>
        </aside>
        <div class="tb-stage">
            <div class="signup-canvas" aria-label="Signup page preview">
                <div class="signup-sheet"></div>
            </div>
        </div>
        <aside class="tb-inspector" aria-label="Signup settings">
            <h2>Content</h2>
            <label>Public headline<input class="form-control" name="headline" maxlength="180" placeholder="Join our newsletter" value="{{ old('headline', $record->headline ?? ($newsletter ? 'Get our monthly newsletter' : '')) }}" required></label>
            <label>Description<textarea class="form-control" name="description" rows="3" maxlength="1000" placeholder="What readers will receive">{{ old('description', $record->description ?? ($newsletter ? 'News and updates, once a month.' : '')) }}</textarea></label>
            <label>Consent statement<textarea class="form-control" name="consent_text" maxlength="255" rows="3" placeholder="I agree to receive email updates" required>{{ old('consent_text', $record->consent_text ?? ($newsletter ? 'I agree to receive the monthly newsletter by email.' : '')) }}</textarea></label>
            <section data-settings>
                <h2 data-selected>Header</h2>
                <div class="signup-tools">
                    @foreach(['up'=>'arrow-up','down'=>'arrow-down','remove'=>'trash-alt'] as $action=>$icon)
                        <button type="button" data-move="{{ $action }}" aria-label="{{ ucfirst($action) }} block" title="{{ ucfirst($action) }} block"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></button>
                    @endforeach
                </div>
                <label data-block-text>Block text<textarea class="form-control" maxlength="2000" rows="3" data-text></textarea></label>
                <label data-block-image>Image URL<input type="url" pattern="https://.*" class="form-control" data-image placeholder="https://"></label>
                <label>Alignment<select class="form-control" data-align><option value="left">Left</option><option value="center">Center</option><option value="right">Right</option></select></label>
                @include('workbench.animation-fields')
            </section>
            <h2>Delivery</h2>
            <label>List tag<select aria-label="List tag" class="form-control" name="tag_id" required>@foreach($tags as $tag)<option value="{{ $tag->id }}" @selected(old('tag_id', $record->tag_id ?? null) == $tag->id)>{{ $tag->name }}</option>@endforeach</select></label>
            <label>Email service<select aria-label="Email service" class="form-control" name="email_service_id" required>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('email_service_id', $record->email_service_id ?? null) == $service->id)>{{ $service->name }}</option>@endforeach</select></label>
            <label>From name<input class="form-control" name="from_name" maxlength="120" value="{{ old('from_name', $record->from_name ?? '') }}" required></label>
            <label>From email<input class="form-control" type="email" name="from_email" maxlength="254" value="{{ old('from_email', $record->from_email ?? '') }}" required></label>
        </aside>
    </div>
    <p role="status" data-editor-status></p>
</form>
<template id="signup-fields">
    <div class="signup-fields" inert>
        @foreach(['Email','First name','Last name'] as $label)
            <label>{{ $label }}<input disabled></label>
        @endforeach
        <label class="signup-consent"><input type="checkbox" disabled><span></span></label>
        <button type="button"></button>
    </div>
</template>
@endsection
@push('js')
<script defer src="{{ asset('workbench/signup-builder.js') }}"></script>
@endpush
