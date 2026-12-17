<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Subscriber;

final class LeadQualification
{
    public const OPTIONS = ['qualified'=>'Qualified', 'unqualified'=>'Unqualified'];

    // Request-scoped. Resolve the status once for a whole import, including new rows.
    private array $imports = [];

    public function beginImport(int $workspace, string $choice, bool $prospect): int
    {
        $id = $this->resolve($workspace, $choice);
        $this->imports[$workspace] = ['id'=>$id, 'prospect'=>$prospect];
        return $id;
    }

    public function endImport(int $workspace): void
    {
        unset($this->imports[$workspace]);
    }

    public function creating(Subscriber $lead): void
    {
        $workspace = (int) $lead->workspace_id;
        if (isset($this->imports[$workspace])) {
            $lead->outreach_only = $this->imports[$workspace]['prospect'];
        }
        $lead->workflow_status_id ??= $this->imports[$workspace]['id'] ?? $this->resolve($workspace, 'qualified');
    }

    private function resolve(int $workspace, string $choice): int
    {
        $key = ['workspace_id'=>$workspace, 'scope'=>'contact', 'normalized'=>$choice];
        $status = DB::table('workflow_statuses')->where($key);
        if ($id = $status->value('id')) {
            return (int) $id;
        }
        DB::table('workflow_statuses')->insertOrIgnore($key + ['name'=>self::OPTIONS[$choice]]);
        return (int) $status->sole()->id;
    }
}
