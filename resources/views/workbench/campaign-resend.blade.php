@extends('sendportal::layouts.app')
@section('title', 'Resend · '.$campaign->name)
@section('heading', 'Create targeted resend draft')
@section('content')
<p>Select leads who received this campaign. Eligibility is checked again before creating a draft, and scheduling requires a separate review.</p>
<form method="post" action="{{ route('sendportal.campaigns.tools.resend.store', $campaign->id) }}">@csrf
<div class="card"><div class="card-table table-responsive"><table class="table"><thead><tr><th>Select</th><th>Lead</th></tr></thead><tbody>@forelse($messages as $message)<tr><td><input type="checkbox" name="lead_ids[]" value="{{ $message->subscriber_id }}" @disabled(!$message->subscriber_id) aria-label="Select {{ $message->recipient_email }}"></td><td>{{ $message->recipient_email }}</td></tr>@empty<tr><td colspan="2">No sent emails.</td></tr>@endforelse</tbody></table></div></div><button class="btn btn-primary mt-3">Create draft for selected leads</button></form>{{ $messages->links() }}
@endsection
