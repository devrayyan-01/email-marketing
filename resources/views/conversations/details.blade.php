@extends('sendportal::layouts.app')
@section('title', 'Lead details')
@section('heading', 'Lead details')
@section('content')
<div class="wb-list-page">
    <section class="wb-list-section">
        <header class="wb-section-heading"><h2>{{ $contact->email }}</h2></header>
        @if($errors->any())<p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>@endif
        <form class="wb-page-fields" method="post" action="{{ route('conversations.update', $contact->id) }}">@csrf

        <div class="form-group"><label for="crm-stage">Pipeline stage</label><select id="crm-stage" class="form-control" name="stage">@foreach(['new','contacted','interested','qualified','customer','lost'] as $stage)<option value="{{ $stage }}" @selected(($crm->stage ?? 'new')===$stage)>{{ ucfirst($stage) }}</option>@endforeach</select></div>

        <div class="form-group"><label for="crm-interest">Interest</label><select id="crm-interest" class="form-control" name="interest">@foreach(['unknown','interested','uninterested','follow_up'] as $interest)<option value="{{ $interest }}" @selected(($crm->interest ?? 'unknown')===$interest)>{{ ucfirst(str_replace('_',' ',$interest)) }}</option>@endforeach</select></div>
        @if(auth()->user()->ownsCurrentWorkspace())
        <div class="form-group"><label for="crm-assignee_id">Owner</label><select id="crm-assignee_id" class="form-control" name="assignee_id"><option value="">Unassigned</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(($crm->assignee_id ?? null)===$member->id)>{{ $member->name }}</option>@endforeach</select></div>@endif

        <div class="form-group">
            <label for="score-mode">Scoring</label>
            <select class="form-control" name="manual_score" id="score-mode">
                <option value="0" @selected(!($crm->manual_score ?? false))>Automatic</option>
                <option value="1" @selected($crm->manual_score ?? false)>Manual</option>
            </select>
        </div>

        <div class="form-group">
            <label for="lead-score">Lead score (0 to 100)</label>
            <input class="form-control" id="lead-score" type="number" name="score" min="0" max="100" required value="{{ $crm->score ?? 0 }}">
            <small>Automatic scores refresh every 15 minutes from the last 90 days of activity.</small>
        </div>
        <script>
        (() => {
            const mode = document.getElementById('score-mode');
            const update = () => document.getElementById('lead-score').readOnly = mode.value === '0';
            mode.addEventListener('change',update);
            update();
        })();
        </script>

        <div class="form-group"><label for="crm-remind_at">Remind at (UTC)</label><input id="crm-remind_at" class="form-control" type="datetime-local" name="remind_at" value="{{ isset($crm->remind_at) ? str_replace(' ','T',substr($crm->remind_at,0,16)) : '' }}"></div>
        <div class="form-group wb-field-wide"><label><input type="checkbox" name="out_of_office" value="1" @checked($crm->out_of_office ?? false)> Pause follow-ups while out of office</label></div>
        <div class="form-group wb-field-wide"><label for="crm-custom_fields">Custom fields (JSON object)</label><textarea id="crm-custom_fields" class="form-control" name="custom_fields">{{ $crm->custom_fields ?? '{}' }}</textarea></div>
        <div class="wb-field-wide"><button class="btn btn-primary">Save details</button></div>
        </form>
    </section>
</div>
@endsection
