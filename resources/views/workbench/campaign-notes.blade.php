@extends('sendportal::layouts.app')
@section('title', 'Notes · '.$campaign->name)
@section('heading', $campaign->name.' · team notes')
@section('content')
<a href="{{ route('sendportal.campaigns.tools.versions', $campaign->id) }}">Versions</a>
<form method="post" action="{{ route('sendportal.campaigns.tools.notes.store', $campaign->id) }}" class="my-3">@csrf<label for="note-body">Add note</label><textarea id="note-body" name="body" class="form-control" rows="4" maxlength="5000" required></textarea><button class="btn btn-primary mt-2">Save note</button></form>
<div class="card"><div class="card-table table-responsive"><table class="table"><thead><tr><th>Author</th><th>Note</th><th>Date</th></tr></thead><tbody>@forelse($notes as $note)<tr><td>{{ $note->author ?: 'Team member' }}</td><td>{{ $note->body }}</td><td>{{ $note->created_at }}</td></tr>@empty<tr><td colspan="3">No notes yet.</td></tr>@endforelse</tbody></table></div></div>{{ $notes->links() }}
@endsection
