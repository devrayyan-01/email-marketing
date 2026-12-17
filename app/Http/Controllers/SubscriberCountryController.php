<?php

namespace App\Http\Controllers;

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
        $type = $request->input('contact_type');
        $code = LeadGeography::validateCountry($request->input('country'));
        return DB::transaction(function () use ($request, $save, $code, $type, $id) {
            if ($id !== null) {
                $lead = DB::table('sendportal_subscribers')->where('workspace_id', Sendportal::currentWorkspaceId())
                    ->where('id', $id)->lockForUpdate()->first();
                abort_unless($lead, 404);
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
                DB::table('sendportal_subscribers')->where('workspace_id', Sendportal::currentWorkspaceId())
                    ->where('email', $request->input('email'))->update(['outreach_only'=>$type === 'prospect']);
            }
            if ($request->has('country')) {
                LeadGeography::storeCountry(Sendportal::currentWorkspaceId(), $request->input('email'), $code);
            }
            return $response;
        });
    }
}
