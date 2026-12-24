@extends('sendportal::layouts.app')
@section('title', 'Campaigns')
@section('heading', 'Campaigns')
@section('content')
@include('workbench.campaign-switch', ['calendar' => true])
@include('workbench.campaign-calendar')
<div class="wb-records" tabindex="0">
    <table class="table" aria-label="Scheduled dates">
        <thead><tr><th>Campaign</th><th>Scheduled (UTC)</th><th>Delivery status</th><th>Planning status</th><th>Folder</th></tr></thead>
        <tbody>
        @forelse($campaigns as $campaign)
            <tr>
                <td><a href="{{ route('sendportal.campaigns.status', $campaign->id) }}">{{ $campaign->name }}</a></td>
                <td>{{ $campaign->scheduled_at }}</td>
                <td>@include('sendportal::campaigns.partials.status')</td>
                <td>@include('workbench.status-select', ['scope'=>'campaign', 'record'=>$campaign])</td>
                <td>@include('workbench.campaign-folder')</td>
            </tr>
        @empty
            <tr><td colspan="5">No scheduled campaigns for this period.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $campaigns->links() }}
@endsection
