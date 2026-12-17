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
<x-sendportal.select-field name="tags[]" :label="__('Tags')" :options="$tags" :value="$selectedTags" multiple />
@php
    $contactType = !isset($subscriber) || $subscriber->outreach_only ? 'prospect' : 'subscribed';
    $types = ['prospect'=>'Cold outreach', 'subscribed'=>'Newsletter (subscribed)', 'unsubscribed'=>'Unsubscribed'];
    if (!empty($subscriber->unsubscribed_at)) {
        $contactType = 'unsubscribed';
        $types = ['unsubscribed'=>'Unsubscribed'];
    }
@endphp
<x-sendportal.select-field name="contact_type" :label="__('Subscription')"
    :options="$types"
    :value="old('contact_type', $contactType)" />

@push('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.12/dist/css/bootstrap-select.min.css">
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.12/dist/js/bootstrap-select.min.js"></script>
@endpush
