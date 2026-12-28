<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\DeliveryPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeliveryModeController
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless(config('delivery.external') && $request->user()->ownsCurrentWorkspace(), 403);
        $data = $request->validate([
            'mode'=>['required','string','in:disabled,pilot,live'],
            'workspace_id'=>['required','integer'],
        ]);
        $workspace = (int) $request->user()->currentWorkspaceId();
        abort_unless((int) $data['workspace_id'] === $workspace, 409);
        $mode = $data['mode'];
        if (!DeliveryPolicy::current()->permitsMode($workspace, $mode)) {
            throw ValidationException::withMessages([
                'mode'=>'Delivery is unavailable. Check the server policy, test addresses and provider verification.',
            ]);
        }
        DB::table('workspaces')->where('id', $workspace)->where('owner_id', $request->user()->id)
            ->update(['delivery_mode'=>$mode, 'updated_at'=>now()]);

        $destination = $request->input('return_to') === 'operations'
            ? 'sendportal.email_services.operations.index' : 'sendportal.email_services.index';
        return redirect()->route($destination)->with('success', 'Workspace delivery mode updated.');
    }
}
