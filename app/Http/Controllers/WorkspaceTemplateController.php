<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\TemplatesController;
use Sendportal\Base\Models\Template;

final class WorkspaceTemplateController extends TemplatesController
{
    public function index(): View
    {
        $workspace = Sendportal::currentWorkspaceId();
        return parent::index()->with([
            'forms' => DB::table('audience_forms')->where('workspace_id', $workspace)->orderByDesc('id')->get(),
            'steps' => DB::table('audience_welcome_steps')->where('workspace_id', $workspace)->orderBy('step_number')->get()->groupBy('form_id'),
        ]);
    }

    public function create(): View
    {
        return view('workbench.template-builder', ['template' => null]);
    }

    public function edit(int $id): View
    {
        return view('workbench.template-builder', ['template' => $this->workspaceTemplate($id)]);
    }

    public function show(int $id): View
    {
        return view('workbench.template-details', ['template' => $this->workspaceTemplate($id)]);
    }

    private function workspaceTemplate(int $id): Template
    {
        return Template::where('workspace_id', Sendportal::currentWorkspaceId())->findOrFail($id);
    }
}
