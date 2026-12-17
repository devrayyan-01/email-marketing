@extends('sendportal::layouts.app')
@section('title', 'Follow-up sequence')
@section('heading', 'Follow-up sequence')
@section('record-actions')
    @include('outreach.status',['hasSteps'=>$steps->isNotEmpty()])
@endsection
@section('content')
@php
    $rules = ['standard'=>'Same email for everyone','split'=>'50/50 A/B test','opened'=>'Previous email opened','clicked'=>'Previous email clicked','converted'=>'Previous email converted'];
@endphp
<div class="wb-list-page" @if(session('open_sequence')) data-open-created-sequence @endif>
@if($tableView === 'steps')
<section class="wb-list-section">
        <header class="wb-section-heading"><h3>Messages and timing</h3><div class="wb-action-group">
            @if($campaigns->isNotEmpty())<a href="#reuse-email" data-form-title="Use existing email" class="btn btn-light wb-form-launch">Use existing email</a>@endif
            <a href="#compose-email" data-form-title="Add step {{ $steps->count() + 1 }}" data-form-size="wide" class="btn btn-primary wb-form-launch"><i class="fas fa-plus" aria-hidden="true"></i> Add step</a>
        </div></header>
        <div class="wb-records" data-sequence-steps><table class="table"><thead><tr><th>Step</th><th>Subject</th><th>When it sends</th><th>Delivery rule</th><th>Actions</th></tr></thead><tbody>
            @forelse($steps as $step)
                <tr><th scope="row">{{ $step->position }}</th><td>{{ $step->subject }}</td>
                    <td>{{ $step->scheduled_at ? \Carbon\CarbonImmutable::parse($step->scheduled_at, 'UTC')->format('d M Y, H:i').' UTC' : $step->delay_hours.' h after '.($step->position == 1 ? 'enrollment' : 'the previous send') }}</td>
                    <td>{{ $rules[$step->routing] }}@if($step->alternate_campaign_id)<small class="d-block">B &middot; {{ $campaigns->firstWhere('id',$step->alternate_campaign_id)?->name ?? 'Removed email' }}</small>@endif</td>
                    <td><div class="wb-inline-actions">
                        <a href="#message-{{ $step->id }}" data-form-title="Message preview" class="btn btn-sm btn-light wb-form-launch">Preview</a>
                        <a href="{{ route('sendportal.campaigns.edit',$step->campaign_id) }}" class="btn btn-sm btn-light">Edit email</a>
                        @if(!$sequence->active && !$usedSteps->has($step->id))<a href="#rule-{{ $step->id }}" data-form-title="Timing and delivery" class="btn btn-sm btn-light wb-form-launch">Timing &amp; rule</a>@endif
                    </div></td>
                </tr>
            @empty <tr><td colspan="5">No messages yet.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    @elseif($tableView === 'recipients')
    @php
    $sourceKey = $sequence->audience_source_type;
    $source = ($sourceKey === 'tag_id' ? $tags : $segments)->firstWhere('id',$sequence->audience_source_id);
    @endphp
<section class="wb-list-section"><header class="wb-section-heading"><div><h3>Recipients</h3><small>Stops on reply, opt-out or suppression &middot; Automatic enrollment &middot; {{ $sourceKey ? ($source->name ?? 'Source removed') : 'Off' }}</small></div><div class="wb-action-group">
        <a href="#auto-audience" data-form-title="Automatic enrollment" class="btn btn-light wb-form-launch">Automatic enrollment</a>
        <a href="#enroll-contacts" data-form-title="Add recipients" class="btn btn-primary wb-form-launch">Add recipients</a></div></header>
        <div class="wb-records"><table class="table"><thead><tr><th>Email address</th><th>Status</th><th>Next email</th><th>Due (UTC)</th><th>Enrolled (UTC)</th></tr></thead><tbody>
            @forelse($recipients as $person)<tr><th scope="row">{{ $person->email }}</th><td>{{ ucfirst($person->status) }}</td><td>{{ $person->next_subject ?? "\u{2014}" }}</td>
                <td>{{ $person->next_state ?? "\u{2014}" }}</td><td>{{ $person->started_at }}</td></tr>
            @empty<tr><td colspan="5">No enrolled recipients.</td></tr>@endforelse
        </tbody></table></div>{{ $recipients->withQueryString()->links() }}
    </section>
    @elseif($tableView === 'performance')
<section class="wb-list-section"><header class="wb-section-heading"><h3>Step performance</h3></header>
        <div class="wb-records"><table class="table"><thead><tr><th>Step</th><th>Version</th><th>Sent</th><th>Delivered</th><th>Opened</th><th>Clicked</th><th>Confirmed signups</th><th>Converted</th></tr></thead><tbody>
            @foreach($steps as $step)
                @foreach($step->alternate_campaign_id ? ['A','B'] : ['A'] as $variant)
                    @php($metrics = $results->get($step->id,collect())->firstWhere('variant',$variant))
                    <tr><th scope="row">{{ $step->position }}</th><td>{{ $variant }}</td>@foreach(['sent','delivered','opened','clicked','signups','converted'] as $metric)<td>{{ number_format($metrics?->$metric ?? 0) }}</td>@endforeach</tr>
                @endforeach
            @endforeach
            @if($steps->isEmpty())<tr><td colspan="8">No step results yet.</td></tr>@endif
        </tbody></table></div>
    </section>
    @elseif($tableView === 'replies')
<section class="wb-list-section"><header class="wb-section-heading"><h3>Replies</h3></header>
        <div class="wb-records"><table class="table"><thead><tr><th>Sender</th><th>Subject</th><th>Received (UTC)</th><th>Actions</th></tr></thead><tbody>
            @forelse($replies as $reply)<tr><td>{{ $reply->reply_from }}</td><td>{{ $reply->reply_subject ?: 'Reply' }}</td><td>{{ $reply->occurred_at }}</td><td><a class="btn btn-sm btn-light" href="{{ route('replies.show',$reply->id) }}">View reply</a></td></tr>
            @empty<tr><td colspan="4">No replies to this sequence yet.</td></tr>@endforelse
        </tbody></table></div>{{ $replies->withQueryString()->links() }}
    </section>
@endif
</div>
@if($tableView === 'steps')
<details id="compose-email" data-form-section><summary>Add step</summary>
    <form class="wb-sequence-form" method="post" action="{{ route('outreach.steps.store',$sequence->id) }}">@csrf
        <input type="hidden" name="mode" value="compose">
        <label>Subject<input class="form-control" name="subject" required maxlength="255"></label>
        <label>Message<textarea rows="6" class="form-control" name="body" placeholder="Write the email your recipients will receive" required></textarea></label>
        <label>Link address (optional)<input class="form-control" name="link_url" type="url" placeholder="https://"></label>
        <label>Link text<input class="form-control" name="link_label" placeholder="View the collection"></label>
        <label>From name<input class="form-control" name="from_name" required value="{{ old('from_name',$steps->last()?->from_name) }}"></label>
        <label>From email<input type="email" class="form-control" name="from_email" required value="{{ old('from_email',$steps->last()?->from_email) }}"></label>
        <label>Email service<select name="email_service_id" required class="form-control">@foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }}</option>@endforeach</select></label>
        @include('outreach.timing-fields', ['delay' => $steps->isEmpty() ? 0 : 24, 'fixed' => null, 'description' => $steps->isEmpty() ? 'enrollment' : 'the previous send'])
        <button class="btn btn-primary">Save step</button>
    </form>
</details>
<details id="reuse-email" data-form-section><summary>Use existing email</summary><form method="post" class="wb-sequence-form" action="{{ route('outreach.steps.store',$sequence->id) }}">@csrf
    <label>Email campaign<select class="form-control" name="campaign_id" required>@foreach($campaigns as $campaign)<option value="{{ $campaign->id }}">{{ $campaign->name }}</option>@endforeach</select></label>
    @include('outreach.timing-fields', ['delay' => $steps->isEmpty() ? 0 : 24, 'fixed' => null, 'description' => $steps->isEmpty() ? 'enrollment' : 'the previous send'])<button class="btn btn-primary">Add message</button>
</form></details>
@foreach($steps as $step)
<details id="message-{{ $step->id }}" data-form-section><summary>Message preview</summary><h3>{{ $step->subject }}</h3><p>From {{ $step->from_name }} &lt;{{ $step->from_email }}&gt;</p>
    <iframe title="Email body" sandbox referrerpolicy="no-referrer" class="wb-template-preview" srcdoc="&lt;meta http-equiv=&quot;Content-Security-Policy&quot; content=&quot;default-src 'none'; style-src 'unsafe-inline'; img-src https: data:;&quot;&gt;{{ $step->content }}"></iframe>
</details>
@if(!$sequence->active && !$usedSteps->has($step->id))
<details id="rule-{{ $step->id }}" data-form-section><summary>Delivery rule</summary><form class="wb-sequence-form" method="post" action="{{ route('outreach.steps.routing',[$sequence->id,$step->id]) }}">@csrf
    @include('outreach.timing-fields', ['delay' => $step->delay_hours, 'fixed' => $step->scheduled_at, 'description' => $step->position == 1 ? 'enrollment' : 'the previous send'])
    <label>Delivery rule<select class="form-control" name="routing">@foreach($rules as $key=>$label)@if($step->position>1 || in_array($key,['standard','split']))<option value="{{ $key }}" @selected($step->routing===$key)>{{ $label }}</option>@endif @endforeach</select></label>
    <label>Version B email<select class="form-control" name="alternate_campaign_id"><option value="">Choose an email</option>@foreach($campaigns->where('id','!=',$step->campaign_id) as $campaign)<option value="{{ $campaign->id }}" @selected($step->alternate_campaign_id==$campaign->id)>{{ $campaign->name }}</option>@endforeach</select></label>
    <p>A/B testing splits recipients between versions. An engagement rule sends B when the previous email meets the condition, and A otherwise.</p><button class="btn btn-primary">Save rule</button>
</form></details>
@endif
@endforeach
@elseif($tableView === 'recipients')
<details id="enroll-contacts" data-form-section><summary>Add recipients</summary><form method="post" class="wb-sequence-form" action="{{ route('outreach.enrollments.store',$sequence->id) }}">@csrf
    <p>Choose one email, list or segment. Only eligible leads are enrolled.</p>
    <div>Lead email
        @include('workbench.people-picker', ['kind' => 'single'])
    </div>
    <label>List<select class="form-control" name="tag_id"><option value="">Choose list</option>@foreach($tags as $tag)<option value="{{ $tag->id }}">{{ $tag->name }}{{ $tag->purpose === 'mixed' ? '' : ($tag->purpose === 'cold' ? ' (Cold outreach)' : ' (Newsletter)') }}</option>@endforeach</select></label>
    <label>Segment<select class="form-control" name="segment_id"><option value="">Choose segment</option>@foreach($segments as $segment)<option value="{{ $segment->id }}">{{ $segment->name }}</option>@endforeach</select></label>
    <button class="btn btn-primary">Enroll recipients</button>
</form></details>
<details id="auto-audience" data-form-section><summary>Automatic enrollment</summary><form class="wb-sequence-form" method="post" action="{{ route('outreach.audience.save',$sequence->id) }}">@csrf
    <label>Enroll eligible leads from<select class="form-control" name="source"><option value="">Off</option>
        @foreach(['tag_id'=>['Lists',$tags],'segment_id'=>['Segments',$segments]] as $type=>[$label,$choices])<optgroup label="{{ $label }}">@foreach($choices as $item)<option value="{{ $type }}:{{ $item->id }}" @selected($sourceKey===$type && $sequence->audience_source_id==$item->id)>{{ $item->name }}</option>@endforeach</optgroup>@endforeach
    </select></label><p>While active, this sequence enrolls eligible leads as they join the selected audience.</p><button class="btn btn-primary">Save enrollment rule</button>
</form></details>
@endif
@endsection
