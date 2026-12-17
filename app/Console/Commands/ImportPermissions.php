<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ImportPermissions extends Command
{
    protected $signature = 'delivery:permissions {workspace} {--apply}';
    protected $description = 'Validate permission evidence for existing leads from CSV on stdin';

    public function handle(): int
    {
        $workspace = (int) $this->argument('workspace');
        if ($workspace < 1 || fgetcsv(STDIN, escape:'') !== ['email','consented_at','evidence']) {
            $this->error('Expected a workspace ID and email,consented_at,evidence header.');
            return self::FAILURE;
        }
        $line = 1;
        try {
            DB::transaction(function () use ($workspace, &$line): void {
                while (($row = fgetcsv(STDIN, escape:'')) !== false) {
                    ++$line;
                    if (count($row) !== 3) throw new \InvalidArgumentException();
                    [$email,$stamp,$evidence] = array_map('trim',$row);
                    $email = strtolower($email);
                    $at = CarbonImmutable::createFromFormat('Y-m-d\TH:i:s\Z', $stamp, 'UTC');
                    if (!$at || $at->format('Y-m-d\TH:i:s\Z') !== $stamp || $at->isFuture()
                        || !filter_var($email, FILTER_VALIDATE_EMAIL) || $evidence === '' || strlen($evidence)>255) {
                        throw new \InvalidArgumentException();
                    }
                    $scope = ['workspace_id'=>$workspace, 'email'=>$email];
                    $lead = DB::table('sendportal_subscribers')->where($scope)->whereNull('unsubscribed_at')->sole();
                    if (DB::table('outreach_suppressions')->where($scope)->exists()) throw new \InvalidArgumentException();
                    if ($this->option('apply')) {
                        DB::table('delivery_permissions')->insertOrIgnore($scope + [
                            'subscriber_id'=>$lead->id, 'consented_at'=>$at, 'evidence'=>$evidence,
                        ]);
                    }
                }
            });
        } catch (\Throwable) {
            $this->error("Permission import aborted at line $line. No rows committed.");
            return self::FAILURE;
        }
        $this->info(($line - 1).' records validated'.($this->option('apply') ? ' and applied.' : '. Dry run.'));
        return self::SUCCESS;
    }
}
