<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\TemplatesController;
use Sendportal\Base\Models\Template;

final class WorkspaceTemplateController extends TemplatesController
{
    public function show(int $id): View
    {
        $template = Template::where('workspace_id', Sendportal::currentWorkspaceId())->findOrFail($id);

        return view('workbench.template-details', compact('template'));
    }
}
