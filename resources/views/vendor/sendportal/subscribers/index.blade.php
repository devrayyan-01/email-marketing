@extends('sendportal::layouts.app')

@section('title', __('Subscribers'))

@section('heading')
    {{ __('Subscribers') }}
@endsection

@section('content')

    @component('sendportal::layouts.partials.actions')

        @slot('left')
            <form action="{{ route('sendportal.subscribers.index') }}" method="GET" class="form-inline mb-3 mb-md-0">
                <input class="form-control form-control-sm" name="name" type="text" value="{{ request('name') }}"
                       placeholder="{{ __('Search...') }}">

                @include('workbench.tag-filter')
                <label><input type="checkbox" name="status" value="unsubscribed" @checked(request('status') === 'unsubscribed')> Unsubscribed only</label>
                @if(count($tags))
                    <fieldset id="tagFilterSelector" class="wb-filter-options">
                        <legend>Lists</legend>
                        @foreach($tags as $tagId => $tagName)
                            <label><input type="checkbox" name="tags[]" value="{{ $tagId }}"
                                @checked(in_array($tagId, (array) request('tags', [])))> {{ $tagName }}</label>
                        @endforeach
                    </fieldset>
                @endif

                <button type="submit" class="btn btn-light btn-md">{{ __('Search') }}</button>

                @if(request()->anyFilled(['name', 'status', 'tags', 'filter_tags']))
                    <a href="{{ route('sendportal.subscribers.index') }}"
                       class="btn btn-md btn-light">{{ __('Clear') }}</a>
                @endif
            </form>
        @endslot

        @slot('right')
            <div class="wb-action-group wb-list-actions" role="group" aria-label="Lead actions">
                <a class="btn btn-light" href="{{ route('sendportal.tags.index') }}">
                    <i class="fa fa-tag" aria-hidden="true"></i> Lists and tags
                </a>
                <div class="btn-group">
                    <button class="btn btn-light dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">
                        Import / export
                    </button>
                    <div class="dropdown-menu">
                        <a href="{{ route('sendportal.subscribers.import') }}" class="dropdown-item">
                            <i class="fa fa-upload mr-2" aria-hidden="true"></i> {{ __('Import Subscribers') }}
                        </a>
                        <a href="{{ route('sendportal.subscribers.export') }}" class="dropdown-item">
                            <i class="fa fa-download mr-2" aria-hidden="true"></i> {{ __('Export Subscribers') }}
                        </a>
                    </div>
                </div>
                <a class="btn btn-primary" href="{{ route('sendportal.subscribers.create') }}">
                    <i class="fa fa-plus" aria-hidden="true"></i> {{ __('New Subscriber') }}
                </a>
            </div>
        @endslot
    @endcomponent

    <script>
        // Keep values searchable on all 100 rows. Reuse the native controls and
        // workspace-specific options from the first row as others come into view.
        (() => {
            let observer;
            function mount(row) {
                if (!row?.hasAttribute('data-pending-controls')) return;
                const first = row.parentElement.rows[0];
                const contact = row.cells[0].querySelector('a');
                const actions = first.cells[6].querySelector('form').cloneNode(true);
                actions.action = row.dataset.destroy;
                actions.querySelector('[aria-label="Messages"]').href = contact.href;
                actions.querySelector('a:not([aria-label])').href = row.dataset.edit;
                row.cells[6].replaceChildren(actions);
                row.removeAttribute('data-pending-controls');
                observer?.unobserve(row);
            }
            function observeLeadRows() {
                observer?.disconnect();
                const panel = document.querySelector('.wb-lead-panel');
                if (!panel) return;
                const rows = panel.querySelectorAll('[data-pending-controls]');
                if (!window.IntersectionObserver) return rows.forEach(mount);
                observer = new IntersectionObserver(entries => {
                    for (const entry of entries) {
                        if (entry.isIntersecting && entry.target.isConnected) mount(entry.target);
                    }
                }, {root: panel, rootMargin: '320px 0px'});
                rows.forEach(row => observer.observe(row));
            }
            document.addEventListener('DOMContentLoaded', observeLeadRows, {once:true});
            document.addEventListener('workspace:records-updated', observeLeadRows);
            document.addEventListener('focusin', event => mount(event.target.closest('[data-pending-controls]')));
        })();
    </script>
    <noscript><form id="lead-delete" method="POST">@csrf @method('DELETE')</form></noscript>
    <div class="card">
        <div class="card-table table-responsive wb-lead-panel wb-records">
            <table class="table wb-lead-list">
                <thead>
                <tr>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Tags') }}</th>
                    <th>{{ __('Created') }}</th>
                    <th>Subscription</th><th>Score</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @php
                    // A bulk import often shares the same timestamp and list tag.
                    // Reuse formatting within this response only.
                    $relativeDates = [];
                    $scores = \Illuminate\Support\Facades\DB::table('conversation_crm')
                        ->where('workspace_id',auth()->user()->currentWorkspaceId())
                        ->whereIn('subscriber_id',collect($subscribers->items())->pluck('id'))->pluck('score','subscriber_id');
                @endphp
                @forelse($subscribers as $subscriber)
                    @php
                        // Read date casts and the display-name accessor only once per row.
                        $created = $subscriber->created_at;
                        $unsubscribed = $subscriber->unsubscribed_at;
                        $leadName = $subscriber->full_name;
                        $leadUrl = route('sendportal.subscribers.show', $subscriber->id);
                        $editUrl = route('sendportal.subscribers.edit', $subscriber->id);
                        $deleteUrl = route('sendportal.subscribers.destroy', $subscriber->id);
                        $deferControls = $loop->iteration > 16;
                    @endphp
                    <tr @if($deferControls)
                        data-pending-controls data-edit="{{ $editUrl }}" data-destroy="{{ $deleteUrl }}"
                    @endif>
                        <td>
                            <a title="{{ $subscriber->email }}" href="{{ $leadUrl }}">
                                {{ $subscriber->email }}
                            </a>
                        </td>
                        <td><span class="wb-lead-name" title="{{ $leadName }}">{{ $leadName ?: "\u{2014}" }}</span></td>
                        <td>
                            @include('workbench.lead-tags', ['compact' => true])
                        </td>
                        <td><span
                                title="{{ $created }}">{{ $relativeDates[$created->getTimestamp()] ??= $created->diffForHumans() }}</span>
                        </td>
                        <td title="Since {{ \Sendportal\Base\Facades\Helper::displayDate($unsubscribed ?? $created)->format('d M Y') }}">
                            @if($unsubscribed)
                                <span class="badge badge-danger">{{ __('Unsubscribed') }}</span>
                            @elseif($subscriber->outreach_only)
                                <span class="badge badge-secondary">Prospect</span>
                            @else
                                <span class="badge badge-success">{{ __('Subscribed') }}</span>
                            @endif
                        </td>
                        <td>{{ $scores[$subscriber->id] ?? 0 }}</td>
                        @if($deferControls)
                            <td><noscript>
                                <a href="{{ $leadUrl }}">Messages</a>
                                <a href="{{ $editUrl }}">{{ __('Edit') }}</a>
                                <button form="lead-delete" formaction="{{ $deleteUrl }}">{{ __('Delete') }}</button>
                            </noscript></td>
                        @else
                            <td>
                                <form class="wb-inline-actions" action="{{ $deleteUrl }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <a class="btn btn-xs btn-light" href="{{ $leadUrl }}" aria-label="Messages"><i class="far fa-envelope" aria-hidden="true"></i><span class="wb-message-label">Messages</span></a>
                                    <a href="{{ $editUrl }}"
                                       class="btn btn-xs btn-light">{{ __('Edit') }}</a>
                                    <button type="submit"
                                            class="btn btn-xs btn-light delete-subscriber">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <p class="empty-table-text">{{ __('No Subscribers Found') }}</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('sendportal::layouts.partials.pagination', ['records' => $subscribers])

    <script>
        // Live refreshes replace the original rows.
        document.addEventListener('submit', event => {
            if (event.target.matches('.wb-lead-list form.wb-inline-actions') &&
                !confirm('Are you sure you want to permanently delete this lead and all associated data?')) {
                event.preventDefault();
            }
        });
    </script>

@endsection
