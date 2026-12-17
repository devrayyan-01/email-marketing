<?php

declare(strict_types=1);

namespace App\Services\Audience;

use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Tag;

final class SegmentMembership
{
    public function refresh(int $segmentId, int $workspaceId): int
    {
        $segment = DB::table('audience_segments')->where('id', $segmentId)->where('workspace_id', $workspaceId)->first();
        abort_unless($segment, 404);
        $source = Tag::where('workspace_id', $workspaceId)->findOrFail($segment->source_tag_id);
        $target = Tag::where('workspace_id', $workspaceId)->findOrFail($segment->target_tag_id);
        abort_if($source->id === $target->id, 422, 'A segment cannot use its own target tag as a source.');
        $count = 0;
        DB::transaction(function () use ($source, $target, $segment, $workspaceId, $segmentId, &$count): void {
            DB::table('sendportal_tag_subscriber')->where('tag_id', $target->id)->delete();
            $source->subscribers()->where('sendportal_subscribers.workspace_id', $workspaceId)
                ->whereNull('sendportal_subscribers.unsubscribed_at')
                ->when($source->purpose !== 'mixed', fn ($query) => $query->where('sendportal_subscribers.outreach_only', $source->purpose === 'cold'))
                ->when($segment->email_domain, fn ($query) => $query->whereRaw('LOWER(sendportal_subscribers.email) LIKE ?', ['%@'.strtolower($segment->email_domain)]))
                ->select('sendportal_subscribers.id')
                ->chunkById(500, function ($subscribers) use ($target, &$count): void {
                    $ids = $subscribers->pluck('id')->all();
                    $target->subscribers()->syncWithoutDetaching($ids);
                    $count += count($ids);
                }, 'sendportal_subscribers.id', 'id');
            DB::table('audience_segments')->where('id', $segmentId)->where('workspace_id', $workspaceId)
                ->update(['refreshed_at' => now(), 'updated_at' => now()]);
        });
        return $count;
    }
}
