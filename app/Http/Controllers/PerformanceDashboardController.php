<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardPerformance;
use App\Services\LeadGeography;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Sendportal\Base\Http\Controllers\DashboardController;

final class PerformanceDashboardController extends DashboardController
{
    public function index(): View
    {
        if (! request()->routeIs('sendportal.dashboard')) {
            return parent::index();
        }

        return view('workbench.dashboard', $this->dashboardData(request()));
    }

    public function dashboardData(Request $request): array
    {
        [$search, $period] = $this->filters($request);
        $workspace = $request->user()->currentWorkspaceId();

        $recipient = $request->validate(['recipient' => 'nullable|string|max:255'])['recipient'] ?? '';
        $performance = app(DashboardPerformance::class);
        $context = compact('search', 'period', 'workspace');

        // Live snapshots already run in a read-only repeatable-read transaction.
        // Never cache filtered data, user-specific markup or data from a transaction.
        if (DB::transactionLevel() > 0) {
            return $performance->data($workspace, $recipient, $period) + $context;
        }

        $revision = (int) DB::table('workspace_activity')->where('workspace_id', $workspace)->value('revision');
        $context['initialRevision'] = $revision;
        if ($recipient !== '') {
            return $performance->data($workspace, $recipient, $period) + $context;
        }

        // Keep only one aggregate per workspace and allowed period, even during large imports.
        $key = "dashboard:v1:{$workspace}:{$period}";
        $month = now()->format('Y-m');
        $cached = Cache::get($key);
        if (($cached['revision'] ?? null) === $revision && $cached['data']['current_month'] === $month) {
            return $cached['data'] + $context;
        }
        $data = $performance->data($workspace, '', $period);
        Cache::put($key, compact('revision', 'data'), 60);

        return $data + $context;
    }

    public function export(Request $request, DashboardPerformance $performance)
    {
        [$search, $period] = $this->filters($request);
        $rows = $performance->performanceRows($request->user()->currentWorkspaceId(), $search, $period);
        $recipient = $request->validate(['recipient' => 'nullable|string|max:255'])['recipient'] ?? '';
        if ($recipient !== '') $rows->whereRaw('lower(performance.email) = lower(?)', [$recipient]);

        return response()->streamDownload(static function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Email', 'Sent', 'Delivered', 'Opened', 'Clicked', 'Unsubscribed', 'Complaints'], ',', '"', '');
            foreach ($rows->cursor() as $row) {
                $email = preg_match('/^\s*[=+@-]/', $row->email) ? "'".$row->email : $row->email;
                fputcsv($out, [$row->date, $email, $row->sent, $row->delivered, $row->opened, $row->clicked,
                    $row->unsubscribed, $row->complained], ',', '"', '');
            }
            fclose($out);
        }, 'email-performance.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function countryLeads(Request $request, Workspace $workspace, string $country)
    {
        $user = $request->user();
        abort_unless($user->currentWorkspaceId() === (int) $workspace->id && $user->workspaces()->whereKey($workspace->id)->exists(), 403);
        abort_unless(isset(LeadGeography::countries()[$country]), 404);
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000000']);
        $leads = LeadGeography::leads((int) $workspace->id, $country);
        return response()->json([
            'leads' => $leads->map(static fn ($lead) => [
                'name' => trim($lead->first_name.' '.$lead->last_name) ?: $lead->email,
                'url' => route('sendportal.subscribers.show', $lead->id),
            ])->values(),
            'more' => $leads->hasMorePages(),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function filters(Request $request): array
    {
        $search = $request->query('q');
        $period = $request->integer('period', 6);
        return [is_string($search) ? mb_substr(trim($search), 0, 255) : '',
            in_array($period, [3, 6, 12], true) ? $period : 6];
    }
}
