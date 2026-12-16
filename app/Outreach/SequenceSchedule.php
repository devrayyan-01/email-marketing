<?php

declare(strict_types=1);

namespace App\Outreach;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class SequenceSchedule
{
    public static function dueAt(object $enrollment, object $step, ?object $last): CarbonImmutable
    {
        if (!empty($step->scheduled_at)) {
            return CarbonImmutable::parse($step->scheduled_at, 'UTC');
        }
        return CarbonImmutable::parse($last?->sent_at ?? $enrollment->started_at, 'UTC')
            ->addHours($step->delay_hours);
    }

    public static function nextEligible(object $enrollment, iterable $remaining): ?object
    {
        foreach ($remaining as $step) {
            if (!self::missedFixedTime($enrollment, $step)) {
                return $step;
            }
        }
        return null;
    }

    private static function missedFixedTime(object $enrollment, object $step): bool
    {
        return !empty($step->scheduled_at)
            && CarbonImmutable::parse($enrollment->started_at, 'UTC')->greaterThanOrEqualTo(
                CarbonImmutable::parse($step->scheduled_at, 'UTC')
            );
    }

    public static function useAlternate(object $enrollment, object $step, ?object $last): bool
    {
        return match ($step->routing) {
            'split' => hexdec(substr(hash('sha256', $step->id.':'.$enrollment->subscriber_id), 0, 4)) % 2 === 1,
            'opened' => $last && $last->opened_at,
            'clicked' => $last && $last->clicked_at,
            'converted' => $last && $last->converted,
            default => false,
        };
    }

    // Only the most recent step in each enrollment determines the next send.
    public static function latest(int $workspace, array $enrollments): Collection
    {
        return DB::table('outreach_sequence_messages as x')
            ->join('outreach_sequence_steps as s', 's.id', '=', 'x.step_id')
            ->join('sendportal_messages as m', 'm.id', '=', 'x.message_id')
            ->whereIn('x.enrollment_id', $enrollments)->where('m.workspace_id', $workspace)
            ->select('x.enrollment_id', 's.position', 'm.subject', 'm.sent_at', 'm.opened_at', 'm.clicked_at')
            ->selectRaw("exists(select 1 from outreach_events v where v.workspace_id=m.workspace_id
                and v.message_id=m.id and v.event_type='conversion') as converted")
            ->orderByDesc('s.position')
            ->when(count($enrollments) === 1,
                fn ($query) => $query->limit(1),
                fn ($query) => $query->groupLimit(1, 'x.enrollment_id'))
            ->get()->keyBy('enrollment_id');
    }

    public static function describe(object $sequence, Collection $recipients, Collection $steps): void
    {
        $latest = self::latest($sequence->workspace_id, $recipients->pluck('id')->all());
        $ordered = $steps->sortBy('position')->values();
        foreach ($recipients as $person) {
            $person->next_subject = $person->due_at = $person->next_state = null;
            if ($person->status !== 'active') {
                continue;
            }

            $last = $latest->get($person->id);
            if ($last && !$last->sent_at) {
                $person->next_subject = $last->subject;
                $person->next_state = $sequence->active ? 'Queued' : 'Paused';
                continue;
            }

            $step = self::nextEligible($person, $ordered->filter(fn ($row) => $row->position > ($last?->position ?? 0)));
            if (!$step) {
                continue;
            }
            $person->next_subject = self::useAlternate($person, $step, $last)
                ? $step->alternate_subject : $step->subject;
            if (!$sequence->active) {
                $person->next_state = 'Paused';
                continue;
            }
            $person->due_at = self::dueAt($person, $step, $last);
            $person->next_state = $person->due_at->isPast() ? 'Due' : $person->due_at->format('d M Y, H:i');
        }
    }
}
