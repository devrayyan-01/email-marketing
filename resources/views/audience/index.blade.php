@extends('sendportal::layouts.app')

@section('title', 'Audience')
@section('heading', 'Audience')

@section('content')
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <div class="card mb-4"><div class="card-body">
        <h3>Signup forms</h3>
        <p>Each form records consent and sends a confirmation link before adding the contact to its list.</p>
        <form method="post" action="{{ route('audience.forms.store') }}">@csrf
            <div class="form-row">
                <div class="form-group col-md-4"><label>Internal name</label><input class="form-control" name="name" required></div>
                <div class="form-group col-md-4"><label>Public headline</label><input class="form-control" name="headline" required></div>
                <div class="form-group col-md-4"><label>List tag</label><select class="form-control" name="tag_id" required>@foreach($tags as $tag)<option value="{{ $tag->id }}">{{ $tag->name }}</option>@endforeach</select></div>
            </div>
            <div class="form-group"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
            <div class="form-group"><label>Consent statement</label><input class="form-control" name="consent_text" placeholder="I agree to receive email updates from …" required></div>
            <div class="form-row">
                <div class="form-group col-md-4"><label>Email service</label><select class="form-control" name="email_service_id" required>@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-4"><label>From name</label><input class="form-control" name="from_name" required></div>
                <div class="form-group col-md-4"><label>From email</label><input class="form-control" type="email" name="from_email" required></div>
            </div>
            <button class="btn btn-primary" type="submit">Create form</button>
        </form>
    </div></div>

    @foreach($forms as $form)
        <div class="card mb-4"><div class="card-body">
            <h4>{{ $form->name }}</h4>
            <p>Public link: <a href="{{ route('audience.public.show', $form->public_id) }}" target="_blank" rel="noopener">{{ route('audience.public.show', $form->public_id) }}</a></p>
            <h5>Welcome sequence</h5>
            @forelse($steps->get($form->id, collect()) as $step)
                <p>Step {{ $step->step_number }} · {{ $step->subject }} · {{ $step->delay_minutes }} minutes after confirmation · <a href="{{ route('editor.campaigns.edit', $step->campaign_id) }}">Edit and review</a></p>
            @empty <p>No welcome steps yet.</p> @endforelse
            <form method="post" action="{{ route('audience.steps.store', $form->id) }}">@csrf
                <div class="form-row">
                    <div class="form-group col-md-2"><label>Step number</label><input class="form-control" type="number" min="1" max="20" name="step_number" required></div>
                    <div class="form-group col-md-3"><label>Delay in minutes</label><input class="form-control" type="number" min="0" name="delay_minutes" required></div>
                    <div class="form-group col-md-7"><label>Subject</label><input class="form-control" name="subject" required></div>
                </div>
                <div class="form-group"><label>HTML email</label><textarea class="form-control" name="content" rows="5" placeholder="&lt;p&gt;Welcome! &lt;a href=&quot;@{{unsubscribe_url}}&quot;&gt;Unsubscribe&lt;/a&gt;&lt;/p&gt;" required></textarea><small>Include @{{unsubscribe_url}} in every marketing email.</small></div>
                <button class="btn btn-light" type="submit">Save step</button>
            </form>
        </div></div>
    @endforeach

    <div class="card"><div class="card-body">
        <h3>Saved segments</h3>
        <p>Build a segment from an active list tag and optional email domain. In a native campaign, choose the generated “Segment:” tag. Members refresh automatically before the campaign builds its recipient list.</p>
        <form method="post" action="{{ route('audience.segments.store') }}" class="form-row">@csrf
            <div class="form-group col-md-4"><label>Segment name</label><input class="form-control" name="name" required></div>
            <div class="form-group col-md-4"><label>Source list tag</label><select class="form-control" name="source_tag_id">@foreach($tags as $tag)<option value="{{ $tag->id }}">{{ $tag->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-2"><label>Email domain (optional)</label><input class="form-control" name="email_domain" placeholder="example.com"></div>
            <div class="form-group col-md-2"><label>&nbsp;</label><button class="btn btn-primary btn-block" type="submit">Create</button></div>
        </form>
        @foreach($segments as $segment)
            <form method="post" action="{{ route('audience.segments.refresh', $segment->id) }}" class="mb-2">@csrf
                <strong>{{ $segment->name }}</strong>@if($segment->email_domain) · &#64;{{ $segment->email_domain }}@endif · target tag #{{ $segment->target_tag_id }} · refreshed {{ $segment->refreshed_at ?? 'never' }}
                <button class="btn btn-sm btn-light" type="submit">Refresh members</button>
            </form>
        @endforeach
    </div></div>
@endsection
