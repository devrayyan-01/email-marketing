<?php

namespace App\Http\Controllers;

use App\Services\Audience\AudienceTags;
use App\Services\LeadRepository;
use App\Services\LeadGeography;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Subscribers\SubscribersController;
use Sendportal\Base\Http\Requests\SubscriberRequest;

final class SubscriberCountryController extends SubscribersController
{
    public function store(SubscriberRequest $request): RedirectResponse
    {
        return $this->withCountry($request, fn () => parent::store($request));
    }

    public function update(SubscriberRequest $request, int $id): RedirectResponse
    {
        return $this->withCountry($request, fn () => parent::update($request, $id), $id);
    }

    private function withCountry(SubscriberRequest $request, callable $save, ?int $id = null): RedirectResponse
    {
        $request->validate(['contact_type'=>['sometimes','required','string','in:prospect,subscribed,unsubscribed']]);
        $request->validate(['labels'=>['nullable','string','max:3500'],'opt_out'=>['boolean']]);
        $names = $request->has('labels') ? AudienceTags::parse($request->input('labels')) : null;
        $workspace = Sendportal::currentWorkspaceId();
        LeadRepository::validateLists($workspace, $request->input('tags'));
        $code = LeadGeography::validateCountry($request->input('country'));

        return DB::transaction(function () use ($request, $save, $code, $workspace, $id, $names) {
            $rows = DB::table('sendportal_subscribers')->where('workspace_id', $workspace);
            $lead = null;
            if ($id !== null) {
                LeadRepository::lockIdentityWrites($workspace);
                $lead = (clone $rows)->where('id', $id)->lockForUpdate()->firstOrFail();
            }
            $type = $this->contactType($request, $lead, $names);

            // The upstream form flag controls opt-out only. Prospects also need
            // this flag so they are not recorded as people who unsubscribed.
            $request->request->remove('subscribed');
            if ($type !== 'unsubscribed') {
                $request->merge(['subscribed'=>'1']);
            }
            $response = $save();
            $key = $id ?? (clone $rows)->whereRaw('lower(email) = lower(?)', [$request->input('email')])->sole()->id;
            if ($type !== 'unsubscribed') {
                $rows->where('id', $key)->update(['outreach_only'=>$type === 'prospect']);
            }
            if ($names !== null) {
                AudienceTags::saveLead($workspace, $key, $names, $lead->workflow_status_id ?? null);
            }
            if ($request->has('country')) {
                LeadGeography::storeCountry($workspace, $key, $code);
            }
            return $response;
        });
    }

    private function contactType(SubscriberRequest $request, ?object $lead, ?array $names): string
    {
        $legacy = $request->input('contact_type');
        if ($request->boolean('opt_out') || $legacy === 'unsubscribed') return 'unsubscribed';
        if ($lead?->unsubscribed_at) {
            if ($names === null && ($legacy !== null || $request->has('subscribed'))) {
                throw ValidationException::withMessages(['contact_type'=>'This lead opted out. A new confirmed signup is required.']);
            }
            return 'unsubscribed';
        }
        // A newsletter subscription belongs to the original address.
        if ($lead && mb_strtolower($lead->email) !== mb_strtolower($request->input('email'))) return 'prospect';
        if (in_array('Newsletter', $names ?? [], true)) return 'subscribed';
        if (in_array('Cold outreach', $names ?? [], true)) return 'prospect';
        if ($names === null && $legacy !== null) return $legacy;
        if ($lead) return $lead->outreach_only ? 'prospect' : 'subscribed';
        return $names === null && $request->has('subscribed') ? 'subscribed' : 'prospect';
    }
}
