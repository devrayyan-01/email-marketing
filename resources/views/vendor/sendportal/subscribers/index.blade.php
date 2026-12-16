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

                <div class="mr-2">
                    <select name="status" class="form-control form-control-sm">
                        <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>{{ __('All') }}</option>
                        <option
                            value="subscribed" {{ request('status') == 'subscribed' ? 'selected' : '' }}>{{ __('Subscribed') }}</option>
                        <option
                            value="unsubscribed" {{ request('status') == 'unsubscribed' ? 'selected' : '' }}>{{ __('Unsubscribed') }}</option>
                    </select>
                </div>

                @if(count($tags))
                    <fieldset id="tagFilterSelector" class="wb-filter-options">
                        <legend>Lists and tags</legend>
                        @foreach($tags as $tagId => $tagName)
                            <label><input type="checkbox" name="tags[]" value="{{ $tagId }}"
                                @checked(in_array($tagId, (array) request('tags', [])))> {{ $tagName }}</label>
                        @endforeach
                    </fieldset>
                @endif

                <button type="submit" class="btn btn-light btn-md">{{ __('Search') }}</button>

                @if(request()->anyFilled(['name', 'status', 'tags']))
                    <a href="{{ route('sendportal.subscribers.index') }}"
                       class="btn btn-md btn-light">{{ __('Clear') }}</a>
                @endif
            </form>
        @endslot

        @slot('right')
            <div class="wb-action-group wb-list-actions" role="group" aria-label="Lead actions">
                @include('workbench.status-create', ['scope' => 'contact'])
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

    <div class="card">
        <div class="card-table table-responsive wb-lead-panel wb-records">
            <table class="table wb-lead-list">
                <thead>
                <tr>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Tags') }}</th>
                    <th>{{ __('Created') }}</th>
                    <th>Subscription</th>
                    <th>Lead status</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($subscribers as $subscriber)
                    <tr>
                        <td>
                            <a title="{{ $subscriber->email }}" href="{{ route('sendportal.subscribers.show', $subscriber->id) }}">
                                {{ $subscriber->email }}
                            </a>
                        </td>
                        <td><span class="wb-lead-name" title="{{ $subscriber->full_name }}">{{ $subscriber->full_name ?: "\u{2014}" }}</span></td>
                        <td>
                            @include('workbench.lead-tags', ['compact' => true])
                        </td>
                        <td><span
                                title="{{ $subscriber->created_at }}">{{ $subscriber->created_at->diffForHumans() }}</span>
                        </td>
                        <td title="Since {{ \Sendportal\Base\Facades\Helper::displayDate($subscriber->unsubscribed_at ?? $subscriber->created_at)->format('d M Y') }}">
                            @if($subscriber->unsubscribed_at)
                                <span class="badge badge-danger">{{ __('Unsubscribed') }}</span>
                            @else
                                <span class="badge badge-success">{{ __('Subscribed') }}</span>
                            @endif
                        </td>
                        <td>@include('workbench.status-select', ['scope' => 'contact', 'record' => $subscriber])</td>
                        <td>
                            <form class="wb-inline-actions" action="{{ route('sendportal.subscribers.destroy', $subscriber->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <a class="btn btn-xs btn-light" href="{{ route('sendportal.subscribers.show', $subscriber->id) }}" aria-label="Messages"><i class="far fa-envelope" aria-hidden="true"></i><span class="wb-message-label">Messages</span></a>
                                <a href="{{ route('sendportal.subscribers.edit', $subscriber->id) }}"
                                   class="btn btn-xs btn-light">{{ __('Edit') }}</a>
                                <button type="submit"
                                        class="btn btn-xs btn-light delete-subscriber">{{ __('Delete') }}</button>
                            </form>
                        </td>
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
