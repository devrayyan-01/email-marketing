<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

final class NotificationFeed
{
    public const FILTERS = ['all', 'unread', 'replies', 'messages', 'delivery', 'leads'];
    private const READS = 'workspace_notification_reads';

    public function __construct(private int $workspace, private int $user) {}

    // Resolve contact information at read time. Never duplicate email content into the read ledger.
    private function events(?int $take = null): Builder
    {
        $events = DB::table('outreach_events as e')
            ->leftJoin('sendportal_messages as m', function (JoinClause $join) {
                $join->on('m.id', 'e.message_id')->on('m.workspace_id', 'e.workspace_id');
            })
            ->where('e.workspace_id', $this->workspace)->where('e.event_type', 'reply')
            ->selectRaw("concat('reply:',e.id) as event_key, e.id as record_id, 'replies' as category,
                'New reply' as label, e.occurred_at as event_time, coalesce(e.reply_from,m.recipient_email) as contact,
                coalesce(e.reply_subject,m.subject) as subject");

        // A global top N contains at most N rows from each source. Keep ties in
        // the same order as the final merge and only join read state afterwards.
        if ($take !== null) $events->orderByDesc('e.occurred_at')->orderByDesc('e.id')->limit($take);

        foreach ([
            'message' => ['messages', 'New message', 'created_at'],
            'sent' => ['messages', 'Email sent', 'sent_at'],
            'delivered' => ['delivery', 'Email delivered', 'delivered_at'],
            'bounce' => ['delivery', 'Email bounced', 'bounced_at'],
            'complaint' => ['delivery', 'Spam complaint', 'complained_at'],
        ] as $kind => [$category, $label, $timestamp]) {
            $query = DB::table('sendportal_messages')->where('workspace_id', $this->workspace)
                ->whereNotNull($timestamp)
                ->selectRaw("concat('{$kind}:',id), id, '{$category}', '{$label}', {$timestamp}, recipient_email, subject");
            // Once sent, the send replaces the pending message in the feed.
            if ($kind === 'message') $query->whereNull('sent_at');
            if ($take !== null) $query->orderByDesc($timestamp)->orderByDesc('id')->limit($take);
            $events->unionAll($query);
        }
        foreach (['created_at' => 'New lead', 'unsubscribed_at' => 'Unsubscribed'] as $timestamp => $label) {
            $query = DB::table('sendportal_subscribers')->where('workspace_id', $this->workspace)
                ->whereNotNull($timestamp)
                ->selectRaw("concat('lead-{$timestamp}:',id), id, 'leads', '{$label}', {$timestamp}, email,
                    trim(concat(first_name,' ',last_name))");
            if ($take !== null) $query->orderByDesc($timestamp)->orderByDesc('id')->limit($take);
            $events->unionAll($query);
        }

        $alerts = DB::table('conversation_items as i')
            ->join('conversation_crm as c', function (JoinClause $join) {
                $join->on('c.workspace_id', 'i.workspace_id')->on('c.subscriber_id', 'i.subscriber_id');
            })
            ->join('sendportal_subscribers as s', function (JoinClause $join) {
                $join->on('s.workspace_id', 'i.workspace_id')->on('s.id', 'i.subscriber_id');
            })
            ->where('i.workspace_id', $this->workspace)->where('i.kind', 'alert')
            ->where('c.assignee_id', $this->user)
            ->selectRaw("concat('conversation:',i.id), i.subscriber_id, 'conversation', 'Follow-up alert', i.created_at, s.email, i.body");
        if ($take !== null) $alerts->orderByDesc('i.created_at')->orderByDesc('i.id')->limit($take);
        $events->unionAll($alerts);

        $mailboxes = DB::table('mailbox_alerts as a')
            ->join('mailbox_connections as b', function (JoinClause $join) {
                $join->on('b.id', 'a.mailbox_id')->on('b.workspace_id', 'a.workspace_id');
            })
            ->where('a.workspace_id', $this->workspace)
            ->whereIn('a.workspace_id',DB::table('workspaces')->where('owner_id',$this->user)->select('id'))
            ->selectRaw("concat('mailbox:',a.id), a.mailbox_id, 'delivery', 'Mailbox alert', a.created_at, b.address, a.body");
        if ($take !== null) $mailboxes->orderByDesc('a.created_at')->orderByDesc('a.id')->limit($take);
        $events->unionAll($mailboxes);

        if (DB::table('workspace_users')->where('workspace_id',$this->workspace)->where('user_id',$this->user)
            ->where(fn ($q) => $q->where('role','owner')->orWhere(fn ($m) => $m->where('role','member')->where('automation_manager',true)))->exists()) {
            $automation = DB::table('automation_alerts as a')->join('automation_runs as r','r.id','a.run_id')
                ->where('a.workspace_id',$this->workspace)
                ->selectRaw("concat('automation:',a.id), r.automation_id, 'automation', 'Automation', a.created_at, r.email, a.body");
            if ($take !== null) $automation->orderByDesc('a.created_at')->orderByDesc('a.id')->limit($take);
            $events->unionAll($automation);
        }

        return $events;
    }

    public function items(string $filter = 'all', ?int $take = null): Builder
    {
        // Unread is a per-user predicate and must run before limiting.
        $events = $this->events($filter === 'unread' ? null : $take);
        $items = DB::query()->fromSub($events, 'activity')
            ->leftJoin(self::READS.' as r', function (JoinClause $join) {
                $join->on('r.event_key', 'activity.event_key')
                    ->where('r.workspace_id', $this->workspace)->where('r.user_id', $this->user);
            })
            ->select('activity.*', 'r.user_id as read_by');

        return match ($filter) {
            'all' => $items,
            'unread' => $items->whereNull('r.user_id'),
            default => $items->where('category', $filter),
        };
    }

    public function latest(string $filter = 'all', ?int $take = null): Builder
    {
        $items = $this->items($filter, $take)
            ->orderByDesc('event_time')->orderByDesc('record_id')->orderByDesc('activity.event_key');
        return $take === null ? $items : $items->limit($take);
    }

    public function page(string $filter, int $page, int $perPage): LengthAwarePaginator
    {
        $total = $this->items($filter)->count();
        $page = max(1, $page);
        $take = (int) min($total, $page * $perPage);
        return $this->latest($filter, $take)->paginate($perPage, page: $page, total: $total);
    }

    private function badgeKey(): string
    {
        $revision = DB::table('workspace_activity')->where('workspace_id', $this->workspace)->value('revision');
        return "notification-badge:{$this->workspace}:{$this->user}:{$revision}";
    }

    public function badgeCount(): int
    {
        return Cache::remember($this->badgeKey(), 60, function () {
            $read = DB::table(self::READS)->where('workspace_id', $this->workspace)
                ->where('user_id', $this->user)->select('event_key');
            if (!$read->exists()) {
                return DB::query()->fromSub($this->events(100), 'events')->limit(100)->pluck('event_key')->count();
            }
            // Compare keys once. A limited anti-join can probe the entire read
            // ledger for every event when almost everything has been read.
            $keys = DB::query()->fromSub($this->events(), 'activity')->select('event_key');
            return DB::query()->fromRaw('('.$keys->toSql().' EXCEPT '.$read->toSql().') as unread',
                array_merge($keys->getBindings(), $read->getBindings()))
                ->limit(100)->pluck('event_key')->count();
        });
    }

    public function open(string $key): string
    {
        $event = $this->items()->where('activity.event_key', $key)->first();
        abort_unless($event, 404);
        DB::table(self::READS)->insertOrIgnore([
            'workspace_id' => $this->workspace, 'user_id' => $this->user, 'event_key' => $key,
        ]);
        Cache::forget($this->badgeKey());
        $route = match ($event->category) {
            'replies' => 'replies.show',
            'leads' => 'sendportal.subscribers.show',
            'conversation' => 'conversations.show',
            'automation' => 'automations.runs',
            'delivery' => $event->event_key && str_starts_with($event->event_key, 'mailbox:') ? 'mailboxes.index' : 'sendportal.messages.show',
            default => 'sendportal.messages.show',
        };
        return $route === 'mailboxes.index' ? route($route) : route($route, $event->record_id);
    }

    public function markAllRead(): void
    {
        $keys = $this->items('unread')->select('activity.event_key')->selectRaw('?, ?', [$this->workspace, $this->user]);
        DB::table(self::READS)->insertOrIgnoreUsing(['event_key', 'workspace_id', 'user_id'], $keys);
        Cache::forget($this->badgeKey());
    }
}
