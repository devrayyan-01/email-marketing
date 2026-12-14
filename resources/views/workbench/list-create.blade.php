<details id="list-create" data-form-section class="wb-disclosure">
    <summary>Create list</summary>
    <form method="post" action="{{ route('audience.lists.store') }}">@csrf
        <div class="form-group"><label for="list-name">List name</label>
            <input id="list-name" class="form-control" name="name" required maxlength="120" value="{{ old('name') }}"></div>
        <div class="form-group"><label for="list-members">Lead email addresses</label>
            <textarea id="list-members" class="form-control" name="members" rows="4" placeholder="One existing lead per line">{{ old('members') }}</textarea></div>
        <button class="btn btn-primary" type="submit">Create list</button>
    </form>
</details>
