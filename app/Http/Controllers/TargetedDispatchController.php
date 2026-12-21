<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Audience\RecipientPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Campaigns\CampaignDispatchController;
use Sendportal\Base\Http\Requests\CampaignDispatchRequest;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

final class TargetedDispatchController extends CampaignDispatchController
{
    public function send(CampaignDispatchRequest $request, int $id): RedirectResponse
    {
        $workspace = Sendportal::currentWorkspaceId();
        return DB::transaction(function () use ($workspace, $request, $id) {
            $campaign = Campaign::where('workspace_id', $workspace)->lockForUpdate()->findOrFail($id);
            if ($campaign->status_id !== CampaignStatus::STATUS_DRAFT) {
                return redirect()->route('sendportal.campaigns.status', $id);
            }
            if ($request->input('recipients') === 'picked') {
                $data = $request->all();
                $data['filter_lists'] = $data['tags'] ?? [];
                $ids = RecipientPicker::selected($workspace, $data, 'campaign')->pluck('id');
                if ($ids->isEmpty()) {
                    throw ValidationException::withMessages(['lead_ids'=>'No eligible recipients selected.']);
                }
                $campaign->picked_leads = $ids->toJson();
            } else {
                $campaign->picked_leads = null;
            }
            $campaign->save();
            return parent::send($request, $id);
        });
    }
}
