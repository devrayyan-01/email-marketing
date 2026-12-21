<x-sendportal.text-field name="email" :label="__('Email')" type="email" :value="$subscriber->email ?? null" />
<x-sendportal.text-field name="first_name" :label="__('First Name')" :value="$subscriber->first_name ?? null" />
<x-sendportal.text-field name="last_name" :label="__('Last Name')" :value="$subscriber->last_name ?? null" />
@php
    $locations = \App\Services\LeadGeography::countries();
    $countryOptions = ['' => __('Unknown')] + collect($locations)->sortBy('name')->map(fn ($location) => $location['name'])->all();
    $rawMetadata = $subscriber->meta ?? null;
    $metadata = is_array($rawMetadata) ? $rawMetadata : (json_decode($rawMetadata ?? '{}', true) ?? []);
    $selectedCountry = old('country', \App\Services\LeadGeography::code($metadata['country_code'] ?? $metadata['country'] ?? null));
@endphp
<x-sendportal.select-field name="country" :label="__('Country')" :options="$countryOptions" :value="$selectedCountry" />
<x-sendportal.select-field name="tags[]" :label="__('Lists')" :options="$tags" :value="$selectedTags" multiple />
@include('workbench.tag-editor', ['initial'=>isset($subscriber)
    ? \App\Services\Audience\AudienceTags::names($subscriber, $workflowStatuses->get($subscriber->workflow_status_id))
    : \App\Services\Audience\AudienceTags::DEFAULTS])
<label class="form-group"><input type="checkbox" name="opt_out" value="1"
    @checked(old('opt_out', !empty($subscriber->unsubscribed_at))) @disabled(!empty($subscriber->unsubscribed_at))> Unsubscribed</label>

@push('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.12/dist/css/bootstrap-select.min.css">
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.12/dist/js/bootstrap-select.min.js"></script>
@endpush
