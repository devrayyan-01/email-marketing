<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Repositories\Subscribers\PostgresSubscriberTenantRepository;

final class LeadRepository extends PostgresSubscriberTenantRepository
{
    public function findBy($workspaceId, $field, $value, array $relations = [])
    {
        if ($field !== 'email') {
            return parent::findBy($workspaceId, $field, $value, $relations);
        }

        $matches = self::primary($this->getQueryBuilder($workspaceId))->with($relations)
            ->whereRaw('lower(email) = lower(?)', [trim($value)])->limit(2)->get();
        if ($matches->count() > 1) {
            throw ValidationException::withMessages(['email'=>'Multiple leads have this email. Review them before importing.']);
        }

        return $matches->first();
    }

    public static function lockIdentityWrites(int $workspace): void
    {
        // One lock per workspace keeps large CSV transactions from exhausting
        // PostgreSQL's lock pool. New addresses have no row to lock yet.
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['lead-addresses|'.$workspace]);
    }

    protected function executeSave($workspaceId, $instance, array $data)
    {
        // API and manual leads start as prospects. The CSV creating hook applies
        // the import choice. Confirmed signup uses a separate, explicit opt-in.
        if ($instance->exists && ($instance->unsubscribed_at || !isset($data['unsubscribed_at']))) {
            unset($data['unsubscribed_at'], $data['unsubscribe_event_id']);
        }

        if (isset($data['email'])) {
            $email = mb_strtolower(trim($data['email']));
            if (!$instance->exists || mb_strtolower($instance->email) !== $email) {
                self::lockIdentityWrites($workspaceId);
                $duplicate = $this->getQueryBuilder($workspaceId)->whereRaw('lower(email) = ?', [$email])->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages(['email'=>'This workspace already has a lead with this email.']);
                }
                $instance->outreach_only = true;
                $data['email'] = $email;
            } else {
                $data['email'] = $instance->email;
            }
        }

        return parent::executeSave($workspaceId, $instance, $data);
    }

    public function countActive($workspaceId): int
    {
        return self::primary($this->getQueryBuilder($workspaceId))->whereNull('unsubscribed_at')->where('outreach_only', false)->count();
    }

    public static function validateLists(int $workspace, mixed $ids): void
    {
        if ($ids === null || $ids === []) return;
        validator(['tags'=>$ids], ['tags'=>'array|list', 'tags.*'=>'integer|min:1|max:2147483647'])->validate();
        $count = DB::table('sendportal_tags')->where('workspace_id', $workspace)->whereIn('id', $ids)->count();
        if ($count !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['tags'=>'Choose lists in the current workspace.']);
        }
    }

    public static function primary(Builder $query): Builder
    {
        return $query->whereNotExists(fn ($linked) => $linked->selectRaw('1')->from('lead_profiles as linked')
            ->whereColumn('linked.workspace_id','sendportal_subscribers.workspace_id')
            ->whereColumn('linked.subscriber_id','sendportal_subscribers.id')
            ->whereNotNull('linked.merged_into_id'));
    }

    protected function applyStatusFilter(Builder $instance, array $filters): void
    {
        self::primary($instance);
        \App\Services\Audience\AudienceTags::filter($instance, \Sendportal\Base\Facades\Sendportal::currentWorkspaceId(), $filters);
        $status = $filters['status'] ?? null;
        if (in_array($status, ['prospect', 'subscribed'], true)) {
            $instance->whereNull('unsubscribed_at')->where('outreach_only', $status === 'prospect');
            return;
        }

        parent::applyStatusFilter($instance, $filters);
    }
}
