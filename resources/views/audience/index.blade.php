@extends('sendportal::layouts.app')

@section('title', 'Audience')
@section('heading', 'Audience')

@section('content')
<div class="wb-audience-sections">
    <div class="card" id="audience-segments"><div class="card-body">
        <header class="wb-section-heading"><h2>Audience segments</h2>
        <a class="btn btn-primary wb-form-launch" href="#segment-create" data-form-title="Create segment" aria-haspopup="dialog">Create segment</a></header>
        <details id="segment-create" data-form-section class="wb-disclosure" @if($errors->any()) open @endif>
            <summary>Create segment</summary>
            <form method="post" action="{{ route('audience.segments.store') }}" class="form-row">@csrf
                <div class="form-group col-md-4"><label for="segment-name">Segment name</label><input id="segment-name" class="form-control" name="name" required></div>
                <div class="form-group col-md-4"><label for="audience-source_tag_id">Source list tag</label><select id="audience-source_tag_id" class="form-control" name="source_tag_id">@foreach($tags as $tag)<option value="{{ $tag->id }}">{{ $tag->name }}</option>@endforeach</select></div>
                <div class="form-group col-md-2"><label for="audience-email_domain">Email domain (optional)</label><input id="audience-email_domain" class="form-control" name="email_domain" placeholder="example.com"></div>
                <div class="form-group col-md-2"><label>&nbsp;</label><button class="btn btn-primary btn-block" type="submit">Create</button></div>
            </form>
        </details>
        <div class="wb-records" tabindex="0" aria-label="Saved segments">
        @forelse($segments as $segment)
            <form method="post" action="{{ route('audience.segments.refresh', $segment->id) }}" class="mb-2 border-bottom pb-2">@csrf
                <strong>{{ $segment->name }}</strong>@if($segment->email_domain) · &#64;{{ $segment->email_domain }}@endif · target tag #{{ $segment->target_tag_id }} · refreshed {{ $segment->refreshed_at ?? 'never' }}
                <button class="btn btn-sm btn-light" type="submit">Refresh members</button>
            </form>
        @empty
            <p class="text-muted">No segments yet.</p>
        @endforelse
        </div>
    </div></div>
    <div class="card mb-4" id="audience-forms"><div class="card-body">
        <header class="wb-section-heading"><h2>Signup forms</h2></header>

    <div class="wb-records" id="audience-welcome" tabindex="0" aria-label="Signup forms and welcome campaigns">
    @forelse($forms as $form)
        <div class="card mb-4" id="audience-form-{{ $form->id }}" data-sidebar-section="audience-forms"><div class="card-body">
            <h4>{{ $form->name }}</h4>
            <p><a class="btn btn-light btn-sm" href="{{ route('audience.public.show', $form->public_id) }}" target="_blank" rel="noopener">Open signup form</a></p>
            <h5>Welcome sequence</h5>
            @forelse($steps->get($form->id, collect()) as $step)
                <p>Step {{ $step->step_number }} · {{ $step->subject }} · {{ $step->delay_minutes }} minutes after confirmation · <a class="btn btn-light btn-sm" href="{{ route('editor.campaigns.edit', $step->campaign_id) }}">Edit and review</a></p>
            @empty <p>@include('workbench.empty', ['message' => 'No welcome steps yet.'])</p> @endforelse
            <a class="btn btn-primary wb-form-launch" href="#welcome-step-{{ $form->id }}" data-form-title="Add welcome step" aria-haspopup="dialog">Add welcome step</a>
            <details id="welcome-step-{{ $form->id }}" data-form-section class="wb-disclosure" @if($errors->any()) open @endif>
                <summary>Add welcome step</summary>
                <form method="post" action="{{ route('audience.steps.store', $form->id) }}">@csrf
                    <div class="form-row">
                        <div class="form-group col-md-2"><label for="audience-step_number-{{ $form->id }}">Step number</label><input id="audience-step_number-{{ $form->id }}" class="form-control" type="number" min="1" max="20" name="step_number" required></div>
                        <div class="form-group col-md-3"><label for="audience-delay_minutes-{{ $form->id }}">Delay in minutes</label><input id="audience-delay_minutes-{{ $form->id }}" class="form-control" type="number" min="0" name="delay_minutes" required></div>
                        <div class="form-group col-md-7"><label for="audience-subject-{{ $form->id }}">Subject</label><input id="audience-subject-{{ $form->id }}" class="form-control" name="subject" required></div>
                    </div>
                    <div class="form-group"><label for="audience-content-{{ $form->id }}">HTML email</label><textarea id="audience-content-{{ $form->id }}" class="form-control" name="content" rows="5" placeholder="&lt;p&gt;Welcome! &lt;a href=&quot;@{{unsubscribe_url}}&quot;&gt;Unsubscribe&lt;/a&gt;&lt;/p&gt;" required></textarea><small>Include @{{unsubscribe_url}} in every marketing email.</small></div>
                    <button class="btn btn-light" type="submit">Save step</button>
                </form>
            </details>
        </div></div>
    @empty
        <p class="text-muted">No signup forms yet.</p>
    @endforelse
    </div></div></div>

</div>
@endsection
