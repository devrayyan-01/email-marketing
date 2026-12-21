<?php
// Isolated QA only. The transaction rolls back every CRM change.
declare(strict_types=1);

use App\Services\ConversationReplies;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443') exit(2);

$subscriber = DB::table('sendportal_subscribers')->orderBy('id')->first(['id', 'workspace_id', 'email']);
if (!$subscriber) exit(2);
DB::beginTransaction();
try {
    app(ConversationReplies::class)->ingested((int) $subscriber->workspace_id, $subscriber->email,
        'Automatic reply: Out of Office', 'I am away.');
    $crm = DB::table('conversation_crm')->where('workspace_id', $subscriber->workspace_id)
        ->where('subscriber_id', $subscriber->id)->first();
    if (!$crm || !$crm->out_of_office || !$crm->follow_up_paused) throw new RuntimeException('OOO did not pause follow-up');
    $active = DB::table('outreach_enrollments')->where('workspace_id', $subscriber->workspace_id)
        ->where('subscriber_id', $subscriber->id)->where('status', 'active')->count();
    if ($active) throw new RuntimeException('Active enrollment remains after OOO');
    DB::rollBack();
    echo "Conversation OOO checks passed\n";
} catch (Throwable $e) {
    DB::rollBack();
    throw $e;
}
