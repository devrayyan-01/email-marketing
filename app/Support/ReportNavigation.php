<?php

namespace App\Support;

use App\Http\Controllers\AutomationController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\RecordSelectionController;

final class ReportNavigation
{
    public static function active(): bool
    {
        return request()->routeIs(
            'reports.index', 'dashboard.records', 'activity.reports', 'activity.trend',
            'activity.forms', 'activity.campaigns', 'activity.insights.*',
            'sendportal.campaigns.reports.*', 'automations.results', 'sendportal.journeys.choose'
        ) || (request()->routeIs('sendportal.campaigns.choose') && request()->route('page') !== 'status')
            || (request()->routeIs('outreach.index') && TableViews::active() === 'activity')
            || (request()->routeIs('outreach.sequences.show', 'outreach.choose') && request()->query('view') === 'performance');
    }

    /** Use the same destinations for the directory and secondary tree. */
    public static function tree(): array
    {
        $user = request()->user();
        $owner = $user->ownsCurrentWorkspace();
        $campaign = request()->routeIs('sendportal.campaigns.reports.*')
            ? (request()->route('id') ?? request()->route('campaign')) : null;
        $tabs = [];
        foreach (RecordSelectionController::PAGES['campaigns'] as $page => [$label, $route]) {
            if ($page === 'status') continue;
            $tabs[] = $campaign ? [$label, $route, [$campaign]] :
                [$label, 'sendportal.campaigns.choose', ['page' => $page]];
        }
        $overview = array_shift($tabs);
        $overview[] = $tabs;

        $days = request()->integer('days', 30);
        $period = ['days' => in_array($days, [7, 14, 30, 60, 90], true) ? $days : 30];
        $range = request()->routeIs('activity.insights.*') ? request()->only('from', 'to') : [];
        $insights = [];
        foreach (InsightsController::PAGES as $key => $label) {
            if ($key === 'funnel' || (!$owner && in_array($key, ['revenue', 'saved'], true))) continue;
            $insights[] = [$label, 'activity.insights.'.$key, $range];
        }
        $tree = [
            $overview,
            ['Campaign history', 'activity.reports', [], [
                ['Campaign comparison', 'activity.campaigns', $period],
            ]],
            ['Records', 'dashboard.records', [], [
                ['Daily email activity', 'activity.trend', $period],
                ['Form conversion', 'activity.forms', $period],
            ]],
            ['Marketing funnel', 'activity.insights.funnel', $range, $insights],
        ];
        if (AutomationController::allowed($user)) {
            $tree[] = request()->routeIs('automations.results')
                ? ['Step results', 'automations.results', [request()->route('id')]]
                : ['Step results', 'sendportal.journeys.choose', ['page' => 'results']];
        }
        if ($owner) {
            $tree[] = ['Delivery and reply activity', 'outreach.index', ['view' => 'activity'], [
                request()->routeIs('outreach.sequences.show')
                    ? ['Step performance', 'outreach.sequences.show', [request()->route('sequence') ?? request()->route('id'), 'view' => 'performance']]
                    : ['Step performance', 'outreach.choose', ['page' => 'details', 'view' => 'performance']],
            ]];
        }
        return $tree;
    }
}
