@extends('sendportal::layouts.app')
@section('title', 'Automation runs')
@section('heading', 'Automation runs')
@section('content')
<div class="wb-list-page">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <section class="wb-list-section"><header class="wb-section-heading"><div><h2>{{ $flow->name }}</h2><p>{{ $flow->active ? 'Active' : ($flow->published_at ? 'Paused' : 'Draft') }}@if($flow->published_at) · v{{ $flow->version }}@endif · {{ number_format($runs->total()) }} runs@if($heldCount) · {{ number_format($heldCount) }} held for revision@endif</p></div><div class="wb-action-group"><a class="btn btn-light" href="{{ route('automations.index') }}">Automations</a><a class="btn btn-light" href="{{ route('automations.edit',$flow->id) }}">{{ $flow->published_at ? 'Revise journey' : 'Edit journey' }}</a>@if($heldCount)<form method="post" action="{{ route('automations.release',$flow->id) }}">@csrf<input type="hidden" name="workspace_id" value="{{ $workspace }}"><button type="submit" class="btn btn-primary">Release held runs</button></form>@endif</div></header>
        <div class="wb-records" tabindex="0" aria-label="Automation runs"><table class="table"><thead><tr><th>Contact</th><th>Status</th><th>Next action</th><th>Detail</th><th>Actions</th></tr></thead><tbody>
            @forelse($runs as $run)<tr><th scope="row">{{ $run->email }}</th><td>{{ $run->version_paused ? 'Held for revision · ' : '' }}{{ ucfirst(str_replace('_',' ',$run->status)) }}</td><td>{{ $run->due_at ? \Carbon\Carbon::parse($run->due_at)->format('d M Y, H:i') . ' UTC' : '—' }}</td><td>{{ $run->detail ?: '—' }}</td><td><div class="wb-inline-actions">
                @if($run->status === 'approval' && !$run->version_paused)<form method="post" action="{{ route('automations.decision',[$flow->id,$run->id]) }}">@csrf<input type="hidden" name="workspace_id" value="{{ $workspace }}"><input type="hidden" name="revision" value="{{ $run->revision }}"><input type="hidden" name="action" value="approve"><button type="submit" class="btn btn-sm btn-primary">Approve</button></form>@endif
                @if(in_array($run->status,['approval','running','queued','waiting','paused'],true))<form method="post" action="{{ route('automations.decision',[$flow->id,$run->id]) }}">@csrf<input type="hidden" name="workspace_id" value="{{ $workspace }}"><input type="hidden" name="revision" value="{{ $run->revision }}"><input type="hidden" name="action" value="stop"><button type="submit" class="btn btn-sm btn-light">Stop</button></form>@endif
            </div></td></tr>
            @empty<tr><td colspan="5">No contacts have entered this journey yet.</td></tr>@endforelse
        </tbody></table></div>{{ $runs->links() }}
    </section>
</div>
@endsection
