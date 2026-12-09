<?php

namespace App\Http\Controllers;

use App\Services\LeadGeography;
use Illuminate\Http\RedirectResponse;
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
        return $this->withCountry($request, fn () => parent::update($request, $id));
    }

    private function withCountry(SubscriberRequest $request, callable $save): RedirectResponse
    {
        $code = LeadGeography::validateCountry($request->input('country'));
        return DB::transaction(function () use ($request, $save, $code) {
            $response = $save();
            if ($request->has('country')) {
                LeadGeography::storeCountry(Sendportal::currentWorkspaceId(), $request->input('email'), $code);
            }
            return $response;
        });
    }
}
