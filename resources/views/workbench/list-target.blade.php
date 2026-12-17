@if($tag->purpose !== 'cold')
    <a class="btn btn-sm btn-light" href="{{ route('sendportal.campaigns.create', ['target_list' => $tag->id]) }}">Target list</a>
@elseif($sequences->isNotEmpty())
    <form method="post" class="wb-inline-actions" action="{{ route('outreach.lists.enroll') }}">
        @csrf
        <input type="hidden" name="tag_id" value="{{ $tag->id }}">
        <select name="sequence_id" class="form-control wb-status-select" required aria-label="Sequence for {{ $tag->name }}">
            <option value="">Choose sequence</option>
            @foreach($sequences as $sequence)
                <option value="{{ $sequence->id }}">{{ $sequence->name }} ({{ $sequence->active ? 'Active' : 'Paused' }})</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-light" type="submit">Enroll list</button>
    </form>
@elseif(auth()->user()->ownsCurrentWorkspace())
    <a class="btn btn-sm btn-light" href="{{ route('outreach.index', ['view'=>'sequences']) }}">Set up outreach</a>
@endif
