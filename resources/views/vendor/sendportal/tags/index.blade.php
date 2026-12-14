@extends('sendportal::layouts.app')

@section('title', __('Lists and tags'))

@section('heading')
    {{ __('Lists and tags') }}
@endsection

@section('content')
    @component('sendportal::layouts.partials.actions')

        @slot('right')
            <a class="btn btn-light wb-form-launch" href="#list-create" data-form-title="Create list" aria-haspopup="dialog">Create list</a>
            <a class="btn btn-primary btn-md btn-flat" href="{{ route('sendportal.tags.create') }}">
                <i class="fa fa-plus"></i> {{ __('New Tag') }}
            </a>
        @endslot
    @endcomponent

    <div class="card">
        <div class="card-table">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Subscribers') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($tags as $tag)
                    <tr>
                        <td>
                            <a href="{{ route('sendportal.tags.edit', $tag->id) }}">
                                {{ $tag->name }}
                            </a>
                        </td>
                        <td>{{ $tag->subscribers_count }}</td>
                        <td>
                            <a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.create', ['target_list' => $tag->id]) }}">Target list</a>
                            @include('sendportal::tags.partials.actions')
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
