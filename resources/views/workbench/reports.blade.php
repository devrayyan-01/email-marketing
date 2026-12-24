@extends('sendportal::layouts.app')
@section('title', 'Reports')
@section('heading', 'Reports')
@push('css')
<link rel="stylesheet" href="{{ asset('workbench/dashboard-header.css') }}">
<style>
@media(max-width: 36rem) {
    .mail-workbench #workspace-main .wb-records table.wb-report-directory {table-layout:fixed;min-width:0;width:100%}
    .mail-workbench #workspace-main .wb-report-directory tr > :is(td,th) {white-space:normal;overflow-wrap:anywhere;padding-inline:.4rem}
    .mail-workbench #workspace-main .wb-report-directory tr > :last-child {width:5rem}
}
</style>
@endpush
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <div class="wb-records" tabindex="0" aria-label="All reports">
            <table class="table wb-report-directory">
                <thead><tr><th>Report</th><th>Section</th><th class="td-fit">Actions</th></tr></thead>
                <tbody>
                @foreach(\App\Support\ReportNavigation::tree() as $group)
                    @foreach([$group, ...($group[3] ?? [])] as $report)
                        @php
                            [$label, $destination, $params] = $report;
                            $url = route($destination, $params);
                            $category = match ($group[1]) {
                                'sendportal.campaigns.choose', 'activity.reports' => 'Campaigns',
                                'sendportal.journeys.choose' => 'Automations',
                                'outreach.index' => 'Outreach',
                                'dashboard.records' => 'Activity',
                                default => 'Marketing',
                            };
                        @endphp
                        <tr>
                            <th scope="row"><a data-report-link href="{{ $url }}">{{ $label }}</a></th>
                            <td>{{ $category }}</td>
                            <td class="td-fit"><a class="btn btn-sm btn-light" aria-label="Open {{ $label }}" href="{{ $url }}">Open</a></td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
