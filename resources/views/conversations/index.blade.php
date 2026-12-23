@extends('sendportal::layouts.app')
@section('title', 'Conversations')
@section('heading', 'Conversations')
@section('content')
<div class="wb-list-page"><section class="wb-list-section"><header class="wb-section-heading"><h2>Inbox</h2></header>
<div class="wb-records" tabindex="0" aria-label="Conversations"><table class="table"><thead><tr><th>Contact</th><th>Stage</th><th>Score</th><th>Interest</th><th>Reminder</th><th>Actions</th></tr></thead><tbody>
@forelse($contacts as $contact)
<tr><th scope="row">{{ trim($contact->first_name.' '.$contact->last_name) ?: $contact->email }}<small class="d-block">{{ $contact->email }}</small></th><td>{{ ucfirst($contact->stage ?? 'new') }}</td><td title="{{ $contact->manual_score ? 'Manual' : 'Automatic' }}">{{ $contact->score ?? 0 }}</td><td>{{ ucfirst(str_replace('_', ' ', $contact->interest ?? 'unknown')) }}</td><td>{{ $contact->remind_at ?? '—' }}</td><td><a class="btn btn-sm btn-light" href="{{ route('conversations.show', $contact->id) }}">Open</a></td></tr>
@empty<tr><td colspan="6">No conversations yet.</td></tr>@endforelse
</tbody></table></div>{{ $contacts->links() }}</section></div>
@endsection
