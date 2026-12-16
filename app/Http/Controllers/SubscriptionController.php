<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Http\Controllers\Subscriptions\SubscriptionsController;
use Sendportal\Base\Http\Requests\SubscriptionToggleRequest;

final class SubscriptionController extends SubscriptionsController
{
    public function update(SubscriptionToggleRequest $request, string $messageHash): RedirectResponse
    {
        return DB::transaction(function () use ($request, $messageHash): RedirectResponse {
            $message = $this->resolveMessage($messageHash);
            $lead = $message->subscriber()->where('workspace_id', $message->workspace_id)
                ->lockForUpdate()->firstOrFail();

            // Repeated clicks must not move an opt-out to a later date or another campaign.
            if ($request->boolean('unsubscribed') && $lead->unsubscribed_at !== null) {
                return redirect()->route('sendportal.subscriptions.subscribe', $message->hash)
                    ->with('success', __('You have been successfully removed from the mailing list.'));
            }

            return parent::update($request, $messageHash);
        }, 3);
    }
}
