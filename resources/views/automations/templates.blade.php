@extends('sendportal::layouts.app')
@section('title', 'Automation templates')
@section('heading', 'Automation templates')
@section('content')
<div class="wb-list-page">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    <section class="wb-list-section"><header class="wb-section-heading"><div><h2>Saved journeys</h2><p>Use a template to create a new automation.</p></div><div class="wb-action-group"><a class="btn btn-light" href="{{ route('automations.index') }}">Automations</a><a class="btn btn-primary" href="{{ route('automations.create') }}">Build a journey</a></div></header>
        <div class="wb-records" tabindex="0" aria-label="Automation templates"><table class="table"><thead><tr><th>Template</th><th>Saved</th><th>Action</th></tr></thead><tbody>
            @forelse($templates as $template)<tr><th scope="row">{{ $template->name }}</th><td>{{ $template->updated_at ? \Carbon\Carbon::parse($template->updated_at)->format('d M Y') : '—' }}</td><td><a class="btn btn-sm btn-primary" href="{{ route('automations.create',['template'=>$template->id]) }}">Use template</a></td></tr>
            @empty<tr><td colspan="3">No templates saved yet. Save a journey as a template from the builder.</td></tr>@endforelse
        </tbody></table></div>{{ $templates->links() }}
    </section>
</div>
@endsection
