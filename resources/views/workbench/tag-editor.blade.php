<div class="form-group wb-tag-editor" data-tag-editor>
    <label>Tags
        <input type="text" name="labels" class="form-control" autocomplete="off" maxlength="3500"
            value="{{ ($inline ?? false) ? implode(', ', $initial) : old('labels', implode(', ', $initial)) }}"
            placeholder="Add tags separated by commas">
    </label>
</div>
@once
    @push('js')
    <datalist id="wb-tag-options">
        @foreach(\App\Services\Audience\AudienceTags::options(auth()->user()->currentWorkspaceId()) as $name)
            <option value="{{ $name }}"></option>
        @endforeach
    </datalist>
    @endpush
@endonce
