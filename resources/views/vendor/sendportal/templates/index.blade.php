@extends('sendportal::layouts.app')
@section('title', __('Templates'))
@section('heading', __('Templates'))
@section('content')
<div class="wb-list-page">
@php $tableView = \App\Support\TableViews::active(); @endphp
@if($tableView === 'templates')
<section class="wb-list-section">
    <header class="wb-section-heading"><h2>Email templates</h2>
        <a class="btn btn-primary" href="{{ route('sendportal.templates.create') }}">New template</a>
    </header>
    <div class="wb-records" tabindex="0" aria-label="Email templates"><table class="table">
        <thead><tr><th>Template</th><th>Preview</th><th>Actions</th></tr></thead><tbody>
        @foreach($templates as $template)
            <tr><th scope="row">{{ $template->name }}</th>
                <td>@include('workbench.template-preview', ['compact' => true])</td>
                <td><div class="wb-inline-actions">
                    <a class="btn btn-sm btn-light" href="{{ route('sendportal.templates.show', $template->id) }}">Preview</a>
                    @unless($template->is_in_use)
                        <a class="btn btn-sm btn-light" href="{{ route('sendportal.templates.edit', $template->id) }}">Edit</a>
                        <form method="post" action="{{ route('sendportal.templates.destroy', $template->id) }}">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-light" type="submit">Delete</button></form>
                    @endunless
                </div></td></tr>
        @endforeach
        <tr><th scope="row">Welcome email <small class="wb-demo-label">Demo</small></th><td>Welcome to our newsletter</td>
            <td><a class="btn btn-sm btn-light" href="{{ route('sendportal.templates.create', ['starter'=>'welcome']) }}">Use template</a></td></tr>
        </tbody></table>
    </div>
    {{ $templates->links() }}
</section>
@elseif($tableView === 'forms')
<section class="wb-list-section" id="signup-forms">
    <header class="wb-section-heading"><h2>Signup forms</h2>
        <a class="btn btn-primary" href="{{ route('sendportal.templates.signup') }}">Create signup form</a>
    </header>
    <div class="wb-records" aria-label="Signup forms"><table class="table" @if($forms->isEmpty()) data-detail-summary @endif>
        <thead><tr><th>Form</th><th>Public headline</th><th>Welcome steps</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach($forms as $form)
            <tr id="audience-form-{{ $form->id }}"><th scope="row">{{ $form->name }}</th><td>{{ $form->headline }}</td>
                <td>{{ $steps->get($form->id, collect())->count() }}</td><td><div class="wb-inline-actions">
                    <a class="btn btn-sm btn-light" href="{{ route('audience.public.show', $form->public_id) }}" target="_blank" rel="noopener">Open signup form</a>
                    <a class="btn btn-sm btn-light" href="{{ route('audience.forms.edit', $form->id) }}">Edit form</a>
                    <a class="btn btn-sm btn-light wb-form-launch" href="#welcome-step-{{ $form->id }}" data-form-title="Add welcome step" aria-haspopup="dialog">Add welcome step</a>
                </div></td></tr>
        @endforeach
            <tr><th scope="row">Newsletter signup <small class="wb-demo-label">Demo</small></th><td>Get our monthly newsletter</td><td>&mdash;</td>
                <td><a class="btn btn-sm btn-light" href="{{ route('sendportal.templates.signup', ['starter'=>'newsletter']) }}">Use signup form</a></td></tr>
        </tbody>
    </table></div>
</section>

@elseif($tableView === 'welcome')
<section class="wb-list-section"><header class="wb-section-heading"><h2>Welcome sequence steps</h2></header>
    <div class="wb-records" aria-label="Welcome sequence steps"><table class="table">
        <thead><tr><th>Signup form</th><th>Step</th><th>Subject</th><th>When it sends</th><th>Actions</th></tr></thead><tbody>
        @foreach($forms as $form)
            @foreach($steps->get($form->id, collect()) as $step)
                <tr><th scope="row">{{ $form->name }}</th><td>{{ $step->step_number }}</td><td>{{ $step->subject }}</td><td>{{ $step->scheduled_at ? \Carbon\CarbonImmutable::parse($step->scheduled_at, 'UTC')->format('d M Y, H:i').' UTC' : $step->delay_minutes.' min after confirmation' }}</td>
                    <td><a class="btn btn-sm btn-light" href="{{ route('editor.campaigns.edit', $step->campaign_id) }}">Edit and review</a></td></tr>
            @endforeach
        @endforeach
        @if($steps->isEmpty())<tr><td colspan="5">No welcome steps yet. <a class="btn btn-light" href="{{ route('sendportal.templates.index',['view'=>'forms']) }}">Signup forms</a></td></tr>@endif
        </tbody></table></div>
</section>
@endif
</div>
@if($tableView === 'forms')
@foreach($forms as $form)
<details id="welcome-step-{{ $form->id }}" data-form-section class="wb-disclosure" @if($errors->any()) open @endif>
                <summary>Add welcome step</summary>
                <form method="post" action="{{ route('audience.steps.store', $form->id) }}">@csrf
                    <div class="form-row">
                        <div class="form-group col-md-2"><label for="audience-step_number-{{ $form->id }}">Step number</label><input id="audience-step_number-{{ $form->id }}" class="form-control" type="number" min="1" max="20" name="step_number" required></div>
                        <div class="form-group col-md-3"><label for="audience-timing_mode-{{ $form->id }}">Send timing</label><select id="audience-timing_mode-{{ $form->id }}" class="form-control" name="timing_mode" data-welcome-timing><option value="delay">After confirmation</option><option value="fixed">Specific date and time</option></select></div>
                        <div class="form-group col-md-3" data-welcome-delay><label for="audience-delay_minutes-{{ $form->id }}">Delay in minutes</label><input id="audience-delay_minutes-{{ $form->id }}" class="form-control" type="number" min="0" name="delay_minutes" required></div>
                        <div class="form-group col-md-3" data-welcome-fixed style="display:none"><label for="audience-scheduled_at-{{ $form->id }}">Date and time (UTC)</label><input id="audience-scheduled_at-{{ $form->id }}" class="form-control" type="datetime-local" name="scheduled_at"></div>
                        <div class="form-group col-md-4"><label for="audience-subject-{{ $form->id }}">Subject</label><input id="audience-subject-{{ $form->id }}" class="form-control" name="subject" required></div>
                    </div>
                    <small>Confirmations after a fixed time skip that welcome step.</small>
                    <div class="form-group"><label for="audience-content-{{ $form->id }}">HTML email</label><textarea id="audience-content-{{ $form->id }}" class="form-control" name="content" rows="5" placeholder="&lt;p&gt;Welcome! &lt;a href=&quot;@{{unsubscribe_url}}&quot;&gt;Unsubscribe&lt;/a&gt;&lt;/p&gt;" required></textarea><small>Include @{{unsubscribe_url}} in every marketing email.</small></div>
                    <button class="btn btn-light" type="submit">Save step</button>
                </form>
            </details>
@endforeach
@endif
@endsection
@push('js')
<script>
document.addEventListener('change', function (event) {
    if (!event.target.matches('[data-welcome-timing]')) return;
    const form = event.target.closest('form');
    const fixed = event.target.value === 'fixed';
    form.querySelector('[data-welcome-delay]').style.display = fixed ? 'none' : '';
    form.querySelector('[data-welcome-fixed]').style.display = fixed ? '' : 'none';
    form.querySelector('[name="delay_minutes"]').required = !fixed;
    form.querySelector('[name="scheduled_at"]').required = fixed;
    form.querySelector('[name="scheduled_at"]').disabled = !fixed;
    form.querySelector('[name="delay_minutes"]').disabled = fixed;
});
</script>
@endpush
