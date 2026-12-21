<fieldset class="wb-filter-options wb-tag-choices">
    <legend>Tags</legend>
    <select name="tag_mode" class="form-control" aria-label="Tag selection">
        <option value="any">At least one tag</option>
        <option value="all" @selected(request('tag_mode') === 'all')>All selected tags</option>
    </select>
    @foreach(\App\Services\Audience\AudienceTags::options(auth()->user()->currentWorkspaceId()) as $name)
        <label><input type="checkbox" name="filter_tags[]" value="{{ $name }}"
            @checked(in_array($name, (array)request('filter_tags', []), true))> {{ $name }}</label>
    @endforeach
</fieldset>
