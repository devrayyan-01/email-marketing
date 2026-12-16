<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\TemplatesController;
use Sendportal\Base\Models\Template;
use Sendportal\Base\Models\Campaign;

final class WorkspaceTemplateController extends TemplatesController
{
    public function index(): View
    {
        $workspace = Sendportal::currentWorkspaceId();
        if (\App\Support\TableViews::active() === 'templates') return parent::index();

        return view('sendportal::templates.index', [
            'forms' => DB::table('audience_forms')->where('workspace_id', $workspace)->orderByDesc('id')->get(),
            'steps' => DB::table('audience_welcome_steps')->where('workspace_id', $workspace)->orderBy('step_number')->get()->groupBy('form_id'),
        ]);
    }

    public function create(): View
    {
        return view('workbench.template-builder', ['template' => null, 'signupForms' => $this->signupForms()]);
    }

    public function edit(int $id): View
    {
        return view('workbench.template-builder', ['template' => $this->workspaceTemplate($id), 'signupForms' => $this->signupForms()]);
    }

    public function show(int $id): View
    {
        $template = $this->workspaceTemplate($id);
        $workspace = Sendportal::currentWorkspaceId();
        $query = Campaign::where('workspace_id', $workspace)->where('template_id', $id);
        $campaigns = (clone $query)->orderByDesc('id')->get(['id', 'name']);
        $selected = request()->input('campaign', $campaigns->first()?->id);
        $campaign = $selected ? $query->findOrFail((int) $selected) : null;

        if ($campaign) {
            $template->content = str_replace(['{{content}}', '{{ content }}'], (string) $campaign->content, $template->content);
        }
        $signupForms = $this->signupForms()->filter(fn ($form) => str_contains((string) $template->content,
                route('audience.public.show', $form->public_id)));

        return view('workbench.template-details', compact('template', 'campaigns', 'campaign', 'signupForms'));
    }

    private function signupForms(): \Illuminate\Support\Collection
    {
        return DB::table('audience_forms')->where('workspace_id', Sendportal::currentWorkspaceId())
            ->where('active', true)->orderBy('name')->get(['name', 'public_id']);
    }

    private function workspaceTemplate(int $id): Template
    {
        return Template::where('workspace_id', Sendportal::currentWorkspaceId())->findOrFail($id);
    }
}
