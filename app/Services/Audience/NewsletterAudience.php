<?php

declare(strict_types=1);

namespace App\Services\Audience;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;

final class NewsletterAudience
{
    public static function eligible(int $workspace): Builder
    {
        return \App\Services\RecipientPreferences::apply(\App\Services\LeadRepository::primary(Subscriber::query()),'newsletter')
            ->where('sendportal_subscribers.workspace_id', $workspace)
            ->whereNull('sendportal_subscribers.unsubscribed_at')
            ->where('sendportal_subscribers.outreach_only', false)
            ->whereNotExists(static function (Query $blocked) use ($workspace): void {
                $blocked->selectRaw('1')->from('outreach_suppressions as blocked')
                    ->where('blocked.workspace_id', $workspace)
                    ->whereRaw('blocked.email = LOWER(TRIM(sendportal_subscribers.email))');
            });
    }

    private static function lists(int $workspace): Builder
    {
        return Tag::query()->select(['id','name'])
            ->where('workspace_id', $workspace)->whereIn('purpose', ['newsletter','mixed']);
    }

    public static function preview(int $workspace): array
    {
        $tags = self::lists($workspace)->orderBy('name')->get();
        $counts = self::eligible($workspace)
            ->join('sendportal_tag_subscriber as link', 'link.subscriber_id', '=', 'sendportal_subscribers.id')
            ->whereIn('link.tag_id', $tags->modelKeys())
            ->groupBy('link.tag_id')->selectRaw('link.tag_id, count(distinct link.subscriber_id) as members')
            ->pluck('members', 'link.tag_id');
        foreach ($tags as $tag) {
            $tag->eligible_count = (int) ($counts[$tag->id] ?? 0);
        }

        return ['tags'=>$tags, 'subscriberCount'=>self::eligible($workspace)->count()];
    }

    public static function forCampaign(Campaign $campaign): Builder
    {
        $workspace = (int) $campaign->workspace_id;
        $query = self::eligible($workspace);
        if ($campaign->picked_leads !== null) {
            // Frozen selection, with subscription and suppression checks repeated at dispatch.
            $query->whereIn('sendportal_subscribers.id', \Illuminate\Support\Facades\DB::query()
                ->selectRaw('jsonb_array_elements_text(?::jsonb)::bigint', [$campaign->picked_leads]));
            if (!$campaign->tags()->exists()) return $query;
        } elseif ($campaign->send_to_all) {
            return $query;
        }

        // A semi-join keeps overlapping lists unique without accumulating IDs in PHP.
        $selected = self::lists($workspace)->select('id')
            ->whereIn('id', $campaign->tags()->select('sendportal_tags.id')->toBase());
        return $query->whereIn('sendportal_subscribers.id', static function (Query $members) use ($selected): void {
            $members->select('subscriber_id')->from('sendportal_tag_subscriber')->whereIn('tag_id', $selected);
        });
    }
}
