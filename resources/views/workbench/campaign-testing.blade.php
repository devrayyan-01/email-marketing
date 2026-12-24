@extends('sendportal::layouts.app')
@section('title', 'Testing · '.$campaign->name)
@section('heading', $campaign->name.' · testing centre')
@section('content')
<p>Read-only checks. No email is sent.</p>
<div class="card mb-3"><div class="card-body"><h2 class="h5">Content checks</h2><dl class="row mb-0"><dt class="col-sm-4">Subject</dt><dd class="col-sm-8">{{ $checks['subject_present'] ? $campaign->subject : 'Missing' }}</dd><dt class="col-sm-4">Body</dt><dd class="col-sm-8">{{ $checks['body_present'] ? 'Present' : 'Missing' }}</dd><dt class="col-sm-4">Links</dt><dd class="col-sm-8">{{ $checks['links_checked'] }} found; {{ $checks['unsafe_links'] }} unsafe. {{ $checks['broken_links'] }}</dd><dt class="col-sm-4">Local warnings</dt><dd class="col-sm-8">{{ $checks['spam_risk'] }}</dd></dl></div></div>
<form method="get" class="wb-action-group mb-3" data-standalone-search>
    <input name="search" type="search" class="form-control" style="max-width:22rem" aria-label="Find an eligible lead" placeholder="Lead name or email" value="{{ $search }}">
    <button class="btn btn-light">Search</button>
</form>
@if($leads->isEmpty())<p>No eligible leads found.</p>@endif
<form method="get" action="{{ route('sendportal.campaigns.tools.preview', $campaign->id) }}"><label for="test-lead">Preview personalized copy for eligible lead</label><select id="test-lead" name="lead" class="form-control mb-2" required>@foreach($leads as $lead)<option value="{{ $lead->id }}">{{ $lead->email }}</option>@endforeach</select><button class="btn btn-primary" @disabled($leads->isEmpty())>Open preview</button></form>
{{ $leads->links() }}
<form method="post" action="{{ route('sendportal.campaigns.tools.template', $campaign->id) }}" class="mt-3">@csrf<button class="btn btn-light">Save as template</button></form>
@if(!$campaign->draft)<a class="btn btn-light mt-3" href="{{ route('sendportal.campaigns.tools.resend', $campaign->id) }}">Create targeted resend draft</a>@endif
@endsection
