<form method="post" class="wb-inline-actions" action="{{ route('audience.lists.purpose', $tag->id) }}">
    @csrf
    <select class="form-control wb-status-select" name="purpose" aria-label="List type for {{ $tag->name }}">
        @foreach(['mixed'=>'Mixed','cold'=>'Cold outreach','newsletter'=>'Newsletter'] as $value=>$label)
            <option value="{{ $value }}" @selected($tag->purpose === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-sm btn-light">Save</button>
</form>
