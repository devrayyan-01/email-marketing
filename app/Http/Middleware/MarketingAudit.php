<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MarketingAudit
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $name = $request->route()?->getName();
        if (!$user || !$name || ($request->isMethodSafe() && !$request->routeIs('sendportal.campaigns.duplicate'))
            || $request->routeIs('login','logout','password.*','campaigns.readiness','sendportal.campaigns.tools.*','notifications.*')) {
            return $next($request);
        }
        $workspace = $user->currentWorkspaceId();
        $response = $next($request);
        if (!$workspace || $response->getStatusCode() >= 400 || in_array('errors', $request->session()->get('_flash.new', []), true)) return $response;
        $route = $request->route();
        $campaign = $route->parameter('campaign') ?? ($request->routeIs('sendportal.campaigns.*','campaigns.*') ? $route->parameter('id') : null);
        if (is_object($campaign)) $campaign = $campaign->getKey();
        $record = collect($route->parameters())->map(fn ($v,$k) =>
            is_numeric($v) ? $k.'='.$v : null)->filter()->implode(', ');
        if ($name === 'delivery.mode') $record = 'mode='.$request->input('mode');
        if ($name === 'mailboxes.limits') $record .= ', daily='.$request->integer('daily_limit').', minute='.$request->integer('minute_limit');
        if ($name === 'sendportal.email_services.operations.frequency') $record = 'cap='.($request->input('cap') ?? 'unset');
        DB::table('marketing_audit')->insert([
            'workspace_id'=>$workspace, 'user_id'=>$user->getKey(), 'action'=>$name,
            'campaign_id'=>is_numeric($campaign) ? $campaign : null,
            'record'=>substr($record,0,250), 'created_at'=>now('UTC'),
        ]);
        return $response;
    }
}
