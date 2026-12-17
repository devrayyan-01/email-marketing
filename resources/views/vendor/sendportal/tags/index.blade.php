@extends('sendportal::layouts.app')

@section('title', __('Lists and tags'))

@section('heading')
    {{ __('Lists and tags') }}
@endsection

@section('content')
    @component('sendportal::layouts.partials.actions')

        @slot('right')
            <div class="wb-action-group wb-list-actions" role="group" aria-label="List actions">
                <a class="btn btn-light wb-form-launch" href="#list-create" data-form-title="Create list" aria-haspopup="dialog">Create list</a>
                <a class="btn btn-primary" href="{{ route('sendportal.tags.create') }}">
                    <i class="fa fa-plus" aria-hidden="true"></i> {{ __('New Tag') }}
                </a>
            </div>
        @endslot
    @endcomponent

    <div class="card">
        <div class="card-table">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>Members</th>
                    <th>List type</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($tags as $tag)
                    <tr>
                        <td>
                            <a href="{{ route('sendportal.tags.edit', $tag->id) }}">
                                @include('workbench.tag')
                            </a>
                        </td>
                        <td>{{ $tag->subscribers_count }}</td>
                        <td>
                            @include('workbench.list-type')
                        </td>
                        <td>
                            <div class="wb-inline-actions">
                                @include('workbench.list-target')
                                @include('sendportal::tags.partials.actions')
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="100%">
                            <p class="empty-table-text">{{ __('You have not created any tags.') }}</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('workbench.list-create')
    @include('sendportal::layouts.partials.pagination', ['records' => $tags])

@endsection
