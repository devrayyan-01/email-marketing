<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\CampaignWorkbench;
use App\Services\Audience\NewsletterAudience;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Sendportal\Base\Http\Requests\CampaignStoreRequest;
use Sendportal\Base\Models\Tag;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Campaigns\CampaignsController;

final class CampaignWorkbenchController extends CampaignsController
{
    public function preview(int $id)
    {
        $workspace = Sendportal::currentWorkspaceId();
        $campaign = $this->campaigns->find($workspace, $id);
        if (!$campaign->draft) {
            return redirect()->route('sendportal.campaigns.status', $id);
        }

        return view('sendportal::campaigns.preview', compact('campaign') + NewsletterAudience::preview($workspace));
    }

    public function create(): View
    {
        $view = parent::create();
        if (!request()->has('target_list')) return $view;
        $target = Tag::where('workspace_id', Sendportal::currentWorkspaceId())->findOrFail(request()->integer('target_list'));
        abort_if($target->purpose === 'cold', 422, 'Cold lists use Outreach sequences.');
        return view('workbench.targeted-campaign', $view->getData() + ['target' => $target]);
    }

    public function store(CampaignStoreRequest $request): RedirectResponse
    {
        if (!$request->has('target_list')) return parent::store($request);
        $workspace = Sendportal::currentWorkspaceId();
        $campaign = DB::transaction(function () use ($request, $workspace) {
            $target = Tag::where('workspace_id', $workspace)->lockForUpdate()->findOrFail($request->integer('target_list'));
            abort_if($target->purpose === 'cold', 422, 'Cold lists use Outreach sequences.');
            $attributes = $request->validated();
            $attributes['is_open_tracking'] = $request->boolean('is_open_tracking');
            $attributes['is_click_tracking'] = $request->boolean('is_click_tracking');
            $attributes['send_to_all'] = false;
            $campaign = $this->campaigns->store($workspace, $attributes);
            $campaign->tags()->sync([$target->id]);
            return $campaign;
        });
        return redirect()->route('sendportal.campaigns.preview', $campaign->id);
    }

    public function index(): View
    {
        if (request()->query('view') === 'calendar') {
            return app(CampaignToolsController::class)->calendar(request());
        }
        return view('sendportal::campaigns.index', $this->viewData(request(), $this->tab(request())));
    }

    public function performance(Request $request): View
    {
        return view('workbench.campaign-performance', $this->viewData($request, $this->tab($request), report: true));
    }

    private function tab(Request $request): string
    {
        $tab = $request->query('tab');
        return is_string($tab) && isset(CampaignWorkbench::VIEWS[$tab]) ? $tab : 'all';
    }

    public function sent(): View
    {
        return view('sendportal::campaigns.index', $this->viewData(request(), 'sent'));
    }

    public function status(int $id): View
    {
        $workspaceId = Sendportal::currentWorkspaceId();
        $campaign = $this->campaigns->find($workspaceId, $id, ['status']);
        $progress = DB::table('sendportal_messages')
            ->where('workspace_id', $workspaceId)
            ->where('source_type', $campaign->getMorphClass())
            ->where('source_id', $campaign->id)
            ->selectRaw('count(*) as total, count(sent_at) as submitted')
            ->first();

        return view('workbench.campaign-status', compact('campaign', 'progress'));
    }

    public function live(Request $request, Workspace $workspace): View|\Illuminate\Http\Response
    {
        $user = $request->user();
        abort_unless($user->currentWorkspaceId() === (int) $workspace->id
            && $user->workspaces()->whereKey($workspace->id)->exists(), 403);

        $revision = $this->revision($workspace);
        if ($request->header('X-Initial-Panel') === $user->getAuthIdentifier().':'.$revision) {
            return response()->noContent()->header('Cache-Control', 'private, no-store');
        }

        $tab = $this->tab($request);

        return view('workbench.campaigns-content', $this->viewData($request, $tab, $revision));
    }

    private function revision(Workspace $workspace): int
    {
        return (int) DB::table('workspace_activity')->where('workspace_id', $workspace->id)->value('revision');
    }

    private function viewData(Request $request, string $tab, ?int $revision = null, bool $report = false): array
    {
        $workspace = $request->user()->currentWorkspace();
        abort_unless($workspace, 403);
        $folder = max(0, $request->integer('folder'));
        $options = match ($tab) {
            'sent' => [4 => 'Sent'],
            'cancelled' => [5 => 'Cancelled'],
            'draft' => [1 => 'Draft'],
            'scheduled' => [2 => 'Queued'],
            'active' => [2 => 'Queued', 3 => 'Sending'],
            default => [1 => 'Draft', 2 => 'Queued', 3 => 'Sending', 4 => 'Sent', 5 => 'Cancelled'],
        };
        $status = $request->query('status', 'all');
        $statusFilter = is_scalar($status) && array_key_exists((int) $status, $options)
            ? (string) (int) $status : 'all';
        $days = $request->query('days', 'all') === 'all' ? 'all' : $request->integer('days', 30);
        $days = $days === 'all' || in_array($days, [7, 30, 90], true) ? $days : 30;
        $query = $request->query('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 255) : '';
        $path = route('sendportal.campaigns.index');
        $statuses = $statusFilter === 'all' ? array_keys($options) : [(int) $statusFilter];

        // A change during the query must still cause a refresh on connection.
        $revision ??= $this->revision($workspace);

        return app(CampaignWorkbench::class)->data((int) $workspace->id, $search, $days, $statuses, $path, $tab, $folder, $report)
            + [
                'workspace' => $workspace,
                'revision' => $revision,
                'tab' => $tab,
                'folder' => $folder,
                'folders' => DB::table('campaign_folders')->where('workspace_id', $workspace->id)->orderBy('name')->pluck('name', 'id'),
                'statusOptions' => $options,
                'statusFilter' => $statusFilter,
                'days' => $days,
                'search' => $search,
            ];
    }
}
