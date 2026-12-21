<?php

namespace App\Http\Controllers;

use App\Services\Audience\AudienceTags;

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
        $type = $request->input('contact_type');
        $code = LeadGeography::validateCountry($request->input('country'));
        return DB::transaction(function () use ($request, $save, $code, $type, $id, $names) {
            if ($names !== null) {
                $type = $request->boolean('opt_out') ? 'unsubscribed' :
                    (in_array('Newsletter', $names, true) ? 'subscribed' : 'prospect');
            }
            if ($id !== null) {
                $lead = DB::table('sendportal_subscribers')->where('workspace_id', Sendportal::currentWorkspaceId())
                    ->where('id', $id)->lockForUpdate()->first();
                abort_unless($lead, 404);
                if ($names !== null) {
                    if ($lead->unsubscribed_at) {
                        $type = 'unsubscribed';
                    } elseif (!$request->boolean('opt_out') && !array_intersect($names, AudienceTags::TYPES)) {
                        $type = $lead->outreach_only ? 'prospect' : 'subscribed';
                    }
                }
                if ($lead->unsubscribed_at && ($type === null ? $request->has('subscribed') : $type !== 'unsubscribed')) {
                    throw ValidationException::withMessages(['contact_type'=>'This lead opted out. A new confirmed signup is required.']);
                }
            }
            if ($type !== null) {
                // The upstream controller uses this field only to set or clear an opt-out.
                $request->request->remove('subscribed');
                if ($type !== 'unsubscribed') {
                    $request->merge(['subscribed'=>'1']);
                }
            }
            $response = $save();
            if ($type !== null) {
                $workspace = Sendportal::currentWorkspaceId();
                $row = DB::table('sendportal_subscribers')->where('workspace_id', $workspace);
                $key = $id ?? (clone $row)->whereRaw('lower(email) = lower(?)', [$request->input('email')])->sole()->id;
                if ($type !== 'unsubscribed') {
                    $row->where('id', $key)->update(['outreach_only'=>$type === 'prospect']);
                }
                if ($names !== null) {
                    AudienceTags::saveLead($workspace, $key, $names, $lead->workflow_status_id ?? null);
                }
            }
            if ($request->has('country')) {
                LeadGeography::storeCountry(Sendportal::currentWorkspaceId(), $request->input('email'), $code);
            }
            return $response;
        });
    }
}
