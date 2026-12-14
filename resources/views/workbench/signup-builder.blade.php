@extends('sendportal::layouts.app')
@section('title', 'Create signup form')
@section('heading', 'Create signup form')
@section('content')
    @php($newsletter = request('starter') === 'newsletter')
            <form method="post" action="{{ route('audience.forms.store') }}">@csrf
                <div class="form-row">
                    <div class="form-group col-md-4"><label for="audience-name">Internal name</label><input id="audience-name" class="form-control" name="name" value="{{ old('name', $newsletter ? 'Newsletter signup' : '') }}" required></div>
                    <div class="form-group col-md-4"><label for="audience-headline">Public headline</label><input id="audience-headline" class="form-control" name="headline" value="{{ old('headline', $newsletter ? 'Get our monthly newsletter' : '') }}" required></div>
                    <div class="form-group col-md-4"><label for="audience-tag_id">List tag</label><select id="audience-tag_id" class="form-control" name="tag_id" required>@foreach($tags as $tag)<option value="{{ $tag->id }}" @selected(old('tag_id') == $tag->id)>{{ $tag->name }}</option>@endforeach</select></div>
                </div>
                <div class="form-group"><label for="audience-description">Description</label><textarea id="audience-description" class="form-control" name="description">{{ old('description', $newsletter ? 'News and updates, once a month.' : '') }}</textarea></div>
                <div class="form-group"><label for="audience-consent_text">Consent statement</label><input id="audience-consent_text" class="form-control" name="consent_text" value="{{ old('consent_text', $newsletter ? 'I agree to receive the monthly newsletter by email.' : '') }}" placeholder="I agree to receive email updates from …" required></div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label for="audience-email_service_id">Email service</label><select id="audience-email_service_id" class="form-control" name="email_service_id" required>@foreach($services as $service)<option value="{{ $service->id }}" @selected(old('email_service_id') == $service->id)>{{ $service->name }}</option>@endforeach</select></div>
                    <div class="form-group col-md-4"><label for="audience-from_name">From name</label><input id="audience-from_name" class="form-control" name="from_name" value="{{ old('from_name') }}" required></div>
                    <div class="form-group col-md-4"><label for="audience-from_email">From email</label><input id="audience-from_email" class="form-control" type="email" name="from_email" value="{{ old('from_email') }}" required></div>
                </div>
                <button class="btn btn-primary" type="submit">Create form</button>
            </form>
@endsection
