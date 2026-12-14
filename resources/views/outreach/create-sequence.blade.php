<details id="sequence-create" data-form-section class="wb-disclosure" @if(!isset($sequences) || $sequences->isEmpty() || $errors->has('name')) open @endif>
<summary>Create sequence</summary>
<form class="form-inline mb-3" method="post" action="{{ route('outreach.sequences.store') }}">@csrf
    <label class="mr-2" for="sequence-name">Sequence name</label><input id="sequence-name" name="name" value="{{ old('name') }}" class="form-control mr-2" placeholder="Agency introduction" required maxlength="120">
    <button class="btn btn-primary" type="submit">Create sequence</button>
</form>
</details>
