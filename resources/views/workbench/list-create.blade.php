<details id="list-create" data-form-section class="wb-disclosure">
    <summary>Create list</summary>
    <form method="post" action="{{ route('audience.lists.store') }}">@csrf
        <input type="hidden" name="list_workspace" value="{{ auth()->user()->currentWorkspaceId() }}">
        <div class="form-group"><label for="list-name">List name</label>
            <input id="list-name" class="form-control" name="name" required maxlength="120" value="{{ old('name') }}"></div>
        @include('workbench.tag-editor', ['initial'=>[]])
        <div class="form-group"><span>Leads</span>
            @include('workbench.people-picker', ['kind' => 'leads'])
        </div>
        <details class="form-group" @if(old('members')) open @endif><summary>Paste email addresses</summary>
            <textarea id="list-members" aria-label="Lead email addresses" class="form-control" name="members" rows="4" placeholder="One existing lead per line">{{ old('members') }}</textarea></details>
        <button class="btn btn-primary" type="submit">Create list</button>
    </form>
</details>
