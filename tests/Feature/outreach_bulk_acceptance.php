<?php

declare(strict_types=1);

use App\Models\Workspace;
use App\Outreach\EnrollRecipients;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $ok, string $reason): void {
    if (! $ok) {
        throw new RuntimeException($reason);
    }
};

DB::beginTransaction();
try {
    $workspaceId = Workspace::query()->firstOrFail()->id;
    $run = bin2hex(random_bytes(5));
    $sequence = DB::table('outreach_sequences')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Bulk acceptance '.$run,
        'active' => false, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $segmentSequence = DB::table('outreach_sequences')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Segment acceptance '.$run,
        'active' => false, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $tag = DB::table('sendportal_tags')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Bulk acceptance '.$run,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $segment = DB::table('audience_segments')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => 'Domain acceptance '.$run,
        'source_tag_id' => $tag, 'target_tag_id' => $tag,
        'email_domain' => 'example.com', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $ids = [];
    for ($i = 0; $i < 215; $i++) {
        $email = 'bulk-'.$run.'-'.$i.'@'.($i < 210 ? 'example.com' : 'other.test');
        $ids[] = DB::table('sendportal_subscribers')->insertGetId([
            'workspace_id' => $workspaceId,
            'hash' => (string) Illuminate\Support\Str::uuid(),
            'email' => $email,
            'unsubscribed_at' => $i === 0 ? now() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    $tagged = array_map(static fn (int $id): array => [
        'tag_id' => $tag, 'subscriber_id' => $id,
        'created_at' => now(), 'updated_at' => now(),
    ], $ids);
    DB::table('sendportal_tag_subscriber')->insert($tagged);
    DB::table('outreach_suppressions')->insert([
        'workspace_id' => $workspaceId, 'email' => 'bulk-'.$run.'-1@example.com',
        'reason' => 'bounce', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('outreach_replies')->insert([
        'workspace_id' => $workspaceId, 'email' => 'bulk-'.$run.'-2@example.com',
        'last_replied_at' => now(),
    ]);
    DB::table('outreach_enrollments')->insert([
        'workspace_id' => $workspaceId, 'sequence_id' => $sequence,
        'subscriber_id' => $ids[3], 'status' => 'active',
        'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $messagesBefore = DB::table('sendportal_messages')->count();
    $enroller = app(EnrollRecipients::class);

    $assert($enroller->enroll($workspaceId, $sequence, ['email' => 'bulk-'.$run.'-4@example.com']) === 1,
        'exact email did not enroll');
    $assert($enroller->enroll($workspaceId, $sequence, ['tag_id' => $tag]) === 210,
        'tag enrollment did not include all eligible members beyond the old 200 limit');
    $assert($enroller->enroll($workspaceId, $sequence, ['tag_id' => $tag]) === 0,
        'duplicate bulk enrollment inserted new rows');
    $assert(DB::table('outreach_enrollments')->where('sequence_id', $sequence)->count() === 212,
        'wrong total after exact, prior and bulk enrollments');
    $assert($enroller->enroll($workspaceId, $segmentSequence, ['segment_id' => $segment]) === 207,
        'saved segment did not apply source tag and domain filter');

    $beforeInvalid = DB::table('outreach_enrollments')->where('sequence_id', $segmentSequence)->count();
    $rejected = false;
    try {
        $enroller->enroll($workspaceId, $segmentSequence, ['email' => 'bulk-'.$run.'-4@example.com', 'tag_id' => $tag]);
    } catch (ValidationException) {
        $rejected = true;
    }
    $assert($rejected, 'ambiguous selector accepted');
    $assert(DB::table('outreach_enrollments')->where('sequence_id', $segmentSequence)->count() === $beforeInvalid,
        'invalid selection partly changed enrollments');
    $assert(DB::table('sendportal_messages')->count() === $messagesBefore,
        'enrollment sent or queued messages inline');
    echo "outreach bulk acceptance passed\n";
} finally {
    DB::rollBack();
}
