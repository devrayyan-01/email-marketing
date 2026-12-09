<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardPerformance;
use App\Services\LeadGeography;
use App\Models\Workspace;
use Illuminate\Http\Request;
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

        return app(DashboardPerformance::class)->data($workspace, $request->validate(['recipient' => 'nullable|string|max:255'])['recipient'] ?? '', $period)
            + compact('search', 'period', 'workspace');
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
