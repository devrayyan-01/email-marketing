<?php

declare(strict_types=1);

namespace App\Outreach;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EnrollRecipients
{
    /**
     * Select one recipient, an exact address, a tag, or a saved segment.
     * All eligible enrollments are committed together; message creation stays with the scheduler.
     */
    public function enroll(int $workspaceId, int $sequenceId, array $selection, bool $automatic = false): int
    {
        $selected = array_filter(['subscriber_id', 'email', 'tag_id', 'segment_id', 'picker'],
            static fn (string $key): bool => isset($selection[$key]) && $selection[$key] !== '');
        if (count($selected) !== 1) {
            throw ValidationException::withMessages(['recipients' => 'Choose one lead, email, list or saved segment.']);
        }

        return DB::transaction(function () use ($workspaceId, $sequenceId, $selection, $automatic): int {
            $sequence = DB::table('outreach_sequences')->where('id', $sequenceId)
                ->where('workspace_id', $workspaceId)->lockForUpdate()->first();
            abort_unless($sequence, 404);
            if ($automatic && (!$sequence->active || !$sequence->audience_source_type ||
                ($selection[$sequence->audience_source_type] ?? null) != $sequence->audience_source_id)) return 0;

            $query = $this->eligibleSubscribers($workspaceId, $sequenceId);
            if (isset($selection['picker'])) {
                $picked = \App\Services\Audience\RecipientPicker::selected($workspaceId, $selection['picker'], 'outreach', $sequenceId);
                $query->whereIn('sendportal_subscribers.id', $picked->select('id'));
            } elseif (isset($selection['subscriber_id'])) {
                $query->where('sendportal_subscribers.id', (int) $selection['subscriber_id']);
            } elseif (isset($selection['email'])) {
                $email = strtolower(trim($selection['email']));
                $query->whereRaw('LOWER(sendportal_subscribers.email) = ?', [$email]);
            } else {
                $tagId = isset($selection['tag_id']) ? (int) $selection['tag_id'] : null;
                if (isset($selection['segment_id'])) {
                    $segment = DB::table('audience_segments')->where('id', (int) $selection['segment_id'])
                        ->where('workspace_id', $workspaceId)->first();
                    if (! $segment) {
                        throw ValidationException::withMessages(['segment_id' => 'Choose a saved segment in this workspace.']);
                    }
                    $tagId = (int) $segment->source_tag_id;
                    if ($segment->email_domain) {
                        $query->whereRaw('LOWER(sendportal_subscribers.email) LIKE ?', ['%@'.strtolower($segment->email_domain)]);
                    }
                }
                $purpose = DB::table('sendportal_tags')->where('id', $tagId)->where('workspace_id', $workspaceId)->value('purpose');
                if (!$purpose) {
                    throw ValidationException::withMessages(['tag_id' => 'Choose a tag in this workspace.']);
                }
                if ($purpose !== 'mixed') {
                    $query->where('sendportal_subscribers.outreach_only', $purpose === 'cold');
                }
                $query->whereExists(static function (Builder $member) use ($tagId): void {
                    $member->selectRaw('1')->from('sendportal_tag_subscriber as tagged')
                        ->whereColumn('tagged.subscriber_id', 'sendportal_subscribers.id')
                        ->where('tagged.tag_id', $tagId);
                });
            }

            $inserted = 0;
            $timestamp = now('UTC');
            $query->select('sendportal_subscribers.id')->orderBy('sendportal_subscribers.id')
                ->chunkById(500, function ($subscribers) use ($workspaceId, $sequenceId, $timestamp, &$inserted): void {
                    $rows = $subscribers->map(static fn ($subscriber): array => [
                        'workspace_id' => $workspaceId,
                        'sequence_id' => $sequenceId,
                        'subscriber_id' => $subscriber->id,
                        'status' => 'active',
                        'started_at' => $timestamp,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ])->all();
                    if ($rows) {
                        $inserted += DB::table('outreach_enrollments')->insertOrIgnore($rows);
                    }
                }, 'sendportal_subscribers.id', 'id');

            return $inserted;
        }, 3);
    }

    public function eligibleSubscribers(int $workspaceId, int $sequenceId): Builder
    {
        return \App\Services\RecipientPreferences::apply(DB::table('sendportal_subscribers'),'follow_up')
            ->where('sendportal_subscribers.workspace_id', $workspaceId)
            ->whereNull('sendportal_subscribers.unsubscribed_at')
            ->whereNotExists(static function (Builder $query) use ($workspaceId): void {
                $query->selectRaw('1')->from('conversation_crm as crm')
                    ->where('crm.workspace_id',$workspaceId)->where('crm.follow_up_paused',true)
                    ->whereColumn('crm.subscriber_id','sendportal_subscribers.id');
            })
            ->whereNotExists(static function (Builder $query) use ($workspaceId): void {
                $query->selectRaw('1')->from('outreach_replies as reply')
                    ->where('reply.workspace_id', $workspaceId)
                    ->whereRaw('reply.email = LOWER(TRIM(sendportal_subscribers.email))');
            })
            ->whereNotExists(static function (Builder $query) use ($workspaceId): void {
                $query->selectRaw('1')->from('outreach_suppressions as blocked')
                    ->where('blocked.workspace_id', $workspaceId)
                    ->whereRaw('blocked.email = LOWER(TRIM(sendportal_subscribers.email))');
            })
            ->whereNotExists(static function (Builder $query) use ($sequenceId): void {
                $query->selectRaw('1')->from('outreach_enrollments as enrollment')
                    ->where('enrollment.sequence_id', $sequenceId)
                    ->whereColumn('enrollment.subscriber_id', 'sendportal_subscribers.id');
            });
    }
}
