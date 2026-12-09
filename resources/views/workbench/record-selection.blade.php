@extends('sendportal::layouts.app')
@section('title', $label)
@section('heading', $label)
@section('content')
    <section aria-labelledby="record-selection-title">
        <h2 id="record-selection-title">Choose a {{ $noun }}</h2>
        <form method="get" role="search" class="d-flex align-items-center mb-3">
            <input type="search" class="form-control mr-2" name="q" value="{{ $search }}" maxlength="255" aria-label="Search {{ Str::plural($noun) }}" placeholder="Search {{ Str::plural($noun) }}">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <div class="card"><div class="wb-records" tabindex="0" aria-label="{{ $label }}">
            <ul class="list-group list-group-flush">
                @forelse($records as $record)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $record->label ?: ucfirst($noun).' #'.$record->id }}</span>
                        <a class="btn btn-light" href="{{ route($destination, $record->id) }}" aria-label="Open {{ $label }} for {{ $record->label ?: $record->id }}">Open</a>
                    </li>
                @empty
                    <li class="list-group-item">No matching {{ Str::plural($noun) }}.</li>
                @endforelse
            </ul>
        </div></div>
        {{ $records->links() }}
    </section>
@endsection
