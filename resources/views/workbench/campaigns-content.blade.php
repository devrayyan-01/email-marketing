@php
    $workspaceId = is_object($workspace ?? null) ? $workspace->id : auth()->user()->currentWorkspaceId();
    $mayControl = \App\Http\Controllers\AutomationController::allowed(auth()->user());
    $mayAssignReviewers = auth()->user()->ownsCurrentWorkspace();
@endphp

<div id="campaign-list-content" data-workspace="{{ $workspaceId }}" data-revision="{{ $revision ?? 0 }}" data-tab="{{ $tab }}" data-folder="{{ $folder }}" data-search="{{ $search ?? '' }}" data-status="{{ $statusFilter ?? 'all' }}" data-days="{{ $days }}" data-page="{{ $campaigns->currentPage() }}" data-status-options='@json($statusOptions ?? [])' data-snapshot-url="{{ route('campaigns.live', ['workspace' => $workspaceId, 'tab' => $tab, 'folder' => $folder, 'q' => $search ?? '', 'status' => $statusFilter ?? 'all', 'days' => $days, 'page' => $campaigns->currentPage(), 'per_page' => $campaigns->perPage()]) }}">
    <section class="campaign-panel campaign-list-panel wb-table-section" aria-labelledby="campaign-list-title">
        <div class="campaign-panel-heading"><div><h3 id="campaign-list-title">{{ \App\Services\CampaignWorkbench::VIEWS[$tab] }} campaigns</h3><p>{{ number_format($campaigns->total()) }} matching campaigns</p></div>@include('workbench.status-create', ['scope' => 'campaign'])</div>
        <div class="campaign-list-scroll wb-records" tabindex="0" aria-label="Campaign list, scroll for more rows"><table class="campaign-table" aria-label="Campaigns"><thead><tr><th scope="col">Campaign</th><th scope="col">Folder</th><th scope="col">Delivery status</th><th scope="col">Planning status</th><th scope="col">Sent</th><th scope="col">Delivery</th><th scope="col">Open rate</th><th scope="col">Click rate</th><th scope="col">Created</th><th scope="col">Actions</th></tr></thead><tbody>
            @forelse($campaigns as $campaign)
                @php
                    $row = $campaignRows[$campaign->id] ?? [];
                    $detailUrl = route('sendportal.campaigns.status', $campaign->id);
                    $hasPreview = $campaign->has_content || $campaign->template_id;
                    $openRate = $row['open_rate'] ?? null;
                    $clickRate = $row['click_rate'] ?? null;
                @endphp
                <tr data-campaign-id="{{ $campaign->id }}"><td><div class="campaign-name-cell"><a class="campaign-thumbnail" href="{{ $detailUrl }}" aria-label="Open {{ $campaign->name }}">@if($hasPreview)<img decoding="async" fetchpriority="low" data-preview-src="{{ route('campaigns.thumbnail', $campaign->id) }}" alt="Preview of {{ $campaign->name }}">@else<span aria-hidden="true"><i class="fas fa-envelope"></i></span>@endif</a><div><a class="campaign-name-link" href="{{ $detailUrl }}">{{ $campaign->name }}</a><small>{{ $campaign->subject ?: 'No subject yet' }}</small></div></div></td><td>
                    @if($loop->first)
                        @include('workbench.campaign-folder')
                    @else
                        <span data-campaign-select="folder_id" data-value="{{ $campaign->folder_id }}"
                            data-action="{{ route('sendportal.campaigns.tools.folders.assign', $campaign->id) }}">{{ $folders[$campaign->folder_id] ?? 'No folder' }}</span>
                        <noscript>@include('workbench.campaign-folder', ['fallback' => true])</noscript>
                    @endif
                </td><td>@if($row['paused'] ?? false)<span class="badge badge-warning">Paused</span>@else
                    @include('sendportal::campaigns.partials.status')
                @endif</td><td>
                    @if($loop->first)
                        @include('workbench.status-select', ['scope' => 'campaign', 'record' => $campaign])
                    @else
                        <span data-campaign-select="workflow_status_id" data-value="{{ $campaign->workflow_status_id }}"
                            data-action="{{ route('workflow-statuses.assign', ['campaign', $campaign->id]) }}">{{ $workflowStatuses[$campaign->workflow_status_id] ?? 'Unassigned' }}</span>
                        <noscript>@include('workbench.status-select', ['scope' => 'campaign', 'record' => $campaign, 'fallback' => true])</noscript>
                    @endif
                </td><td>{{ number_format((int) ($row['sent'] ?? 0)) }}</td><td>{{ ($row['delivery_rate'] ?? null) === null ? '—' : number_format($row['delivery_rate'], 1).'%' }}</td><td><div class="campaign-rate-bars" aria-label="Open rate {{ $openRate === null ? 'unavailable' : number_format($openRate, 1).' percent' }}"><span class="campaign-rate-track"><span style="width:{{ max(0,min(100,(float) ($openRate ?? 0))) }}%"></span></span><strong>{{ $openRate === null ? '—' : number_format($openRate, 1).'%' }}</strong></div></td><td><div class="campaign-rate-bars is-click" aria-label="Click rate {{ $clickRate === null ? 'unavailable' : number_format($clickRate, 1).' percent' }}"><span class="campaign-rate-track"><span style="width:{{ max(0,min(100,(float) ($clickRate ?? 0))) }}%"></span></span><strong>{{ $clickRate === null ? '—' : number_format($clickRate, 1).'%' }}</strong></div></td><td><time datetime="{{ $campaign->created_at->toDateString() }}" title="{{ $campaign->created_at }}">{{ $campaign->created_at->format('M j, Y') }}</time></td><td><div class="wb-inline-actions">
                    @if($mayControl)
                        <a class="btn btn-light btn-sm" href="{{ route('sendportal.campaigns.controls.index', $campaign->id) }}">Controls</a>
                    @endif
                    @if($campaign->draft && $mayAssignReviewers)
                        @include('workbench.reviewer-button')
                    @endif
                    <div class="dropdown"><button class="campaign-row-menu btn btn-light btn-sm" type="button" id="campaign-actions-{{ $campaign->id }}" data-toggle="dropdown" data-boundary="viewport" aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $campaign->name }}"><i class="fas fa-ellipsis-h" aria-hidden="true"></i></button><div class="dropdown-menu" aria-labelledby="campaign-actions-{{ $campaign->id }}"><template>@if($campaign->draft)<a href="{{ route('sendportal.campaigns.edit', $campaign->id) }}" class="dropdown-item">Edit</a>@else<a href="{{ route('sendportal.campaigns.reports.index', $campaign->id) }}" class="dropdown-item">View report</a>@endif<a href="{{ route('sendportal.campaigns.duplicate', $campaign->id) }}" class="dropdown-item">Duplicate</a>@if(!in_array((int)$campaign->status_id, [2,3], true))<form method="post" action="{{ route('sendportal.campaigns.tools.archive', $campaign->id) }}">@csrf<button class="dropdown-item" type="submit">{{ $campaign->archived_at ? 'Restore' : 'Archive' }}</button></form>@endif<div class="dropdown-divider"></div><a href="{{ route('sendportal.campaigns.tools.versions', $campaign->id) }}" class="dropdown-item">Version history</a><a href="{{ route('sendportal.campaigns.tools.notes', $campaign->id) }}" class="dropdown-item">Team notes</a><a href="{{ route('sendportal.campaigns.tools.testing', $campaign->id) }}" class="dropdown-item">Testing centre</a><a href="{{ route('sendportal.campaigns.tools.export', $campaign->id) }}" class="dropdown-item">Export CSV</a>@if(!$campaign->draft)<a href="{{ route('sendportal.campaigns.tools.resend', $campaign->id) }}" class="dropdown-item">Targeted resend draft</a>@endif @if($row['can_cancel'] ?? false)<div class="dropdown-divider"></div><a href="{{ route('sendportal.campaigns.confirm-cancel', $campaign->id) }}" class="dropdown-item">Cancel</a>@endif @if($campaign->draft)<div class="dropdown-divider"></div><a href="{{ route('sendportal.campaigns.destroy.confirm', $campaign->id) }}" class="dropdown-item">Delete</a>@endif</template></div></div></div></td></tr>
            @empty
                <tr><td class="campaign-empty" colspan="10">No campaigns match these filters.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="campaign-pagination"><div>{{ $campaigns->links() }}</div></div>
    </section>
</div>
