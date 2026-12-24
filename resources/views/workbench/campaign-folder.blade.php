<form method="post" action="{{ route('sendportal.campaigns.tools.folders.assign', $campaign->id) }}">
    @csrf
    <select class="form-control wb-status-select" name="folder_id" aria-label="Folder for {{ $campaign->name }}" data-auto-status>
        <option value="">No folder</option>
        @foreach($folders as $id => $name)
            <option value="{{ $id }}" @selected($campaign->folder_id == $id)>{{ $name }}</option>
        @endforeach
    </select>
    @unless($fallback ?? false)<noscript>@endunless<button class="btn btn-sm btn-light">Save folder</button>@unless($fallback ?? false)</noscript>@endunless
</form>
