@extends('sendportal::layouts.app')
@php $pageHeading = $automation?->id ? 'Edit automation' : 'New automation'; @endphp
@section('title', $pageHeading)
@section('heading', $pageHeading)

@push('css')<link rel="stylesheet" href="{{ asset('workbench/automation-editor.css').'?v='.filemtime(public_path('workbench/automation-editor.css')) }}">@endpush

@section('content')
@php
    $starter = [
        ['type'=>'send','campaign_id'=>null],
        ['type'=>'wait','minutes'=>4320],
        ['type'=>'if','condition'=>'replied','yes'=>[['type'=>'notify','text'=>'Notify sales about this reply'],['type'=>'stop']],'no'=>[
            ['type'=>'send','campaign_id'=>null],['type'=>'wait','minutes'=>5760],
            ['type'=>'if','condition'=>'purchase','yes'=>[['type'=>'add_tag','tag_id'=>null]],'no'=>[['type'=>'send','campaign_id'=>null]]],
        ]],
    ];
    $definition = old('definition', json_encode($automation->definition ?? (request()->boolean('blank') ? [] : $starter)));
    $editorOptions = ['lists'=>$lists->map(fn($item)=>['id'=>$item->id,'name'=>$item->name])->values(), 'tags'=>$tags->map(fn($item)=>['id'=>$item->id,'name'=>$item->name])->values(), 'campaigns'=>$campaigns->map(fn($item)=>['id'=>$item->id,'name'=>$item->name,'subject'=>$item->subject,'draft'=>(bool)$item->draft])->values(), 'members'=>$members->map(fn($item)=>['id'=>$item->id,'name'=>$item->name])->values(), 'templates'=>$templates->map(fn($item)=>['id'=>$item->id,'name'=>$item->name,'definition'=>$item->definition,'event'=>$item->start_event,'tag'=>$item->start_tag,'existing'=>$item->include_existing])->values()];
    $isRevision = $automation?->id && $automation->published_at;
@endphp
{{-- Keep the journey, step dialog and draft revision together during workspace refreshes. --}}
<div id="automation-workspace" data-live-editor>
<form id="automation-editor" data-fresh="{{ !$automation?->id && !old('definition') && !request()->has('template') ? 1 : 0 }}" class="automation-editor" method="post" action="{{ $automation?->id ? route('automations.update', $automation->id) : route('automations.store') }}">
    @csrf
    @if($automation?->id) @method('PUT') @endif
    <input type="hidden" name="workspace_id" value="{{ auth()->user()->currentWorkspaceId() }}">
    @if($isRevision)<input type="hidden" name="draft_revision" value="{{ $automation->draft_revision }}">@endif
    <input type="hidden" name="definition" id="automation-definition" value="{{ $definition }}">
    <input type="hidden" name="intent" id="automation-intent" value="save">
    <script type="application/json" id="automation-options">@json($editorOptions)</script>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($isRevision)<p class="ae-revision-note">Editing draft version {{ $automation->version + 1 }}. The published version stays active until you publish this draft.</p>@endif
    <section class="ae-canvas" aria-label="Automation journey" data-fit-workspace>
        <div class="ae-topbar">
            <label class="ae-name"><i class="fas fa-pen" aria-hidden="true"></i><span class="sr-only">Automation name</span><input name="name" maxlength="120" required placeholder="Name your automation" value="{{ old('name', $automation->name ?? '') }}"></label>
            <details class="ae-template-menu">
                <summary class="ae-button">Templates <i class="fas fa-chevron-down" aria-hidden="true"></i></summary>
                <div class="ae-template-menu-body">
                    <button type="button" class="btn btn-light" id="ae-blank">Start from scratch</button>
                    <label for="ae-template">Start from template</label>
                    <select id="ae-template"><option value="">Choose saved template</option>@foreach($templates as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach</select>
                    <button type="button" class="btn btn-light" id="ae-load-template">Load template</button>
                </div>
            </details>
            <div class="wb-action-group">
                <button class="btn btn-light" type="button" id="ae-save-template">Save as template</button>
                <button class="btn btn-primary" type="submit">Save automation</button>
            </div>
        </div>
        <div class="ae-flow-scroll" tabindex="0" aria-label="Journey flow. Drag the background or scroll to move.">
            <div id="ae-flow" class="ae-flow">
                <div class="ae-root">
                    <div class="ae-start-heading"><i class="fas fa-bolt" aria-hidden="true"></i> Trigger</div>
                    <div class="ae-setup">
                        <label class="ae-field">Starting list @if($isRevision)<input type="hidden" name="list_id" value="{{ $automation->list_id }}">@endif<select name="list_id" id="ae-list" required @disabled($isRevision)><option value="">Choose a list</option>@foreach($lists as $list)<option value="{{ $list->id }}" @selected((string) old('list_id', $automation->list_id ?? '') === (string)$list->id)>{{ $list->name }}</option>@endforeach</select></label>
                        <label class="ae-field">Start when
                            @if($isRevision)<input type="hidden" name="start_event" value="{{ $automation->start_event }}">@endif
                            <select id="ae-start" name="start_event" @disabled($isRevision)>
                                @foreach(\App\Automation\Engagement::STARTS as $value=>$label)
                                    <option value="{{ $value }}" @selected(old('start_event',$automation->start_event ?? 'listed')===$value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="ae-field" id="ae-tag-field" hidden>Lead tag
                            <input id="ae-start-tag" name="start_tag" maxlength="100" list="ae-lead-tags" value="{{ old('start_tag',$automation->start_tag ?? '') }}" placeholder="e.g. Interested" @readonly($isRevision)>
                            <datalist id="ae-lead-tags">@foreach($tags as $tag)<option value="{{ $tag->name }}"></option>@endforeach</datalist>
                        </label>
                    </div>
                    <div class="ae-trigger-options">
                        <label class="ae-check" id="ae-existing"><input type="hidden" name="include_existing" value="{{ $isRevision ? (int)$automation->include_existing : 0 }}"><input type="checkbox" name="include_existing" value="1" @checked((bool) old('include_existing', $automation->include_existing ?? true)) @disabled($isRevision)><span>Include current list members</span></label>
                        <small id="ae-event-note" hidden>Only new events count after activation.</small>
                    </div>
                </div>
                <div id="ae-steps">
                    <p class="ae-fallback" role="status">If your journey doesn't appear, <a href="{{ request()->fullUrl() }}">reload the editor</a> with JavaScript enabled.</p>
                </div>
            </div>
        </div>
        <div class="ae-canvas-tools">
            <div class="ae-zoom" role="group" aria-label="Flow zoom"><button type="button" id="ae-zoom-out" aria-label="Zoom out" title="Zoom out">−</button><output id="ae-zoom-level" aria-label="Zoom level">100%</output><button type="button" id="ae-zoom-in" aria-label="Zoom in" title="Zoom in">+</button></div>
            <button type="button" class="ae-button ae-center-button" id="ae-center" aria-label="Center flow" title="Center flow"><i class="fas fa-crosshairs" aria-hidden="true"></i><span>Center</span></button>
            <button type="button" class="ae-button" id="ae-expand" aria-label="Full screen" title="Full screen" aria-pressed="false"><i class="fas fa-expand" aria-hidden="true"></i></button>
            <div class="wb-action-group"><button type="button" class="btn btn-light" id="ae-settings" title="Schedule &amp; goal" aria-label="Schedule &amp; goal" aria-controls="ae-controls" aria-expanded="false">
                <i class="fas fa-sliders-h" aria-hidden="true"></i> Schedule &amp; goal
            </button></div>
        </div>
        <div id="ae-controls" aria-label="Journey controls" hidden>
            <header><strong>Schedule &amp; goal</strong><button id="ae-dismiss" type="button" class="ae-button" aria-label="Close settings"><i class="fas fa-times" aria-hidden="true"></i></button></header>
            <div class="ae-setup">
                <label class="ae-field">Exit when<select name="goal"><option value="">No exit goal</option>@foreach(['replied'=>'Lead replies','signup'=>'Lead signs up','purchase'=>'Purchase event','customer'=>'CRM stage is Customer'] as $value=>$label)<option value="{{ $value }}" @selected(old('goal',$automation->goal ?? '')===$value)>{{ $label }}</option>@endforeach</select></label>
                <label class="ae-field">Working day starts<input type="time" name="workday_start" value="{{ old('workday_start',substr($automation->workday_start ?? '09:00',0,5)) }}" required></label>
                <label class="ae-field">Working day ends<input type="time" name="workday_end" value="{{ old('workday_end',substr($automation->workday_end ?? '17:00',0,5)) }}" required></label>
            </div>
            <div class="ae-policy">
                <label class="ae-check"><input type="hidden" name="working_hours_only" value="0"><input type="checkbox" name="working_hours_only" value="1" @checked(old('working_hours_only',$automation->working_hours_only ?? false))><span>Send during lead working hours only</span></label>
                <label class="ae-check"><input type="hidden" name="weekends_allowed" value="0"><input type="checkbox" name="weekends_allowed" value="1" @checked(old('weekends_allowed',$automation->weekends_allowed ?? true))><span>Allow weekends</span></label>
            </div>
        </div>
    </section>
    <div id="ae-status" class="sr-only" role="status" aria-live="polite"></div>
</form>
<dialog id="ae-step-dialog" class="wb-step-dialog" aria-labelledby="ae-inspector-title">
    <form method="dialog">
        <header class="wb-form-heading">
            <h2 id="ae-inspector-title"></h2>
            <button type="button" class="wb-form-close" aria-label="Cancel"><i class="fas fa-times" aria-hidden="true"></i></button>
        </header>
        <div id="ae-inspector-fields"></div>
        <div class="ae-step-actions">
            <button type="submit" class="btn btn-primary" value="apply">Done</button>
            <button type="submit" class="btn btn-light" value="remove" id="ae-remove" formnovalidate>Remove step</button>
        </div>
    </form>
</dialog>
@if($isRevision && $automation->draft_definition)
<section class="ae-publish" aria-labelledby="ae-publish-title"><div><h3 id="ae-publish-title">Choose what happens to current leads</h3><p>New leads follow the revised journey. Current leads keep their saved path.</p></div><form method="post" action="{{ route('automations.publish',$automation->id) }}">@csrf<input type="hidden" name="workspace_id" value="{{ auth()->user()->currentWorkspaceId() }}"><input type="hidden" name="draft_revision" value="{{ $automation->draft_revision }}"><div class="ae-publish-actions"><button type="submit" class="btn btn-primary" name="choice" value="continue">Keep current leads moving</button><button type="submit" class="btn btn-light" name="choice" value="hold">Pause current leads</button></div></form></section>
@endif
</div>
@endsection
@push('js')
<script defer src="{{ asset('workbench/fit-workspace.js').'?v='.filemtime(public_path('workbench/fit-workspace.js')) }}"></script>
<script defer src="{{ asset('workbench/automation-editor.js').'?v='.filemtime(public_path('workbench/automation-editor.js')) }}"></script>@endpush
