<?php

declare(strict_types=1);

namespace App\Services\Audience;

use App\Services\LeadQualification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AudienceTags
{
    public const TYPES = ['cold'=>'Cold outreach', 'newsletter'=>'Newsletter'];
    public const DEFAULTS = ['Qualified','Cold outreach'];

    public static function parse(?string $value, bool $lead = true): array
    {
        $names = [];
        foreach (explode(',', $value ?? '') as $raw) {
            $name = trim($raw);
            if ($name === '') continue;
            $key = mb_strtolower($name);
            $names[$key] ??= match ($key) {
                'qualified','unqualified' => ucfirst($key),
                'cold outreach' => 'Cold outreach',
                'newsletter' => 'Newsletter',
                default => $name,
            };
        }
        validator(['labels'=>array_values($names)], ['labels'=>'array|max:32', 'labels.*'=>'string|max:100'])->validate();
        if (isset($names['cold outreach'], $names['newsletter']) ||
            ($lead && isset($names['qualified'], $names['unqualified']))) {
            throw ValidationException::withMessages(['labels'=>'Choose one tag from each opposing pair.']);
        }
        return array_values($names);
    }

    public static function listData(array $names): array
    {
        $purpose = array_key_first(array_intersect(self::TYPES, $names)) ?? 'mixed';
        return ['purpose'=>$purpose, 'labels'=>json_encode(array_values(array_diff($names, self::TYPES)), JSON_THROW_ON_ERROR)];
    }

    public static function listNames(object $list): array
    {
        return array_merge(array_filter([self::TYPES[$list->purpose] ?? null]), json_decode($list->labels ?? '[]', true));
    }

    public static function names(object $lead, ?string $status): array
    {
        return array_values(array_unique(array_filter([
            $status, ...json_decode($lead->labels ?? '[]', true),
            $lead->unsubscribed_at ? null : ($lead->outreach_only ? 'Cold outreach' : 'Newsletter'),
        ], fn ($name) => $name !== null)));
    }

    // Existing status IDs remain readable for integrations. Custom tags can coexist.
    public static function saveLead(int $workspace, int $id, array $names, ?int $existing = null, bool $merge = false): void
    {
        $query = DB::table('sendportal_subscribers')->where('workspace_id', $workspace)->where('id', $id);
        $choice = array_key_first(array_intersect(LeadQualification::OPTIONS, $names));
        $custom = array_values(array_diff($names, self::TYPES, LeadQualification::OPTIONS));
        $status = $choice ? app(LeadQualification::class)->resolve($workspace, $choice) : null;
        if ($existing && !$choice) {
            $name = DB::table('workflow_statuses')->where('workspace_id', $workspace)->where('id', $existing)->value('name');
            if (in_array($name, $custom, true) || $merge) {
                $status = $existing;
                $custom = array_values(array_diff($custom, [$name]));
            }
        }
        if ($merge) {
            $prior = json_decode($query->lockForUpdate()->value('labels') ?? '[]', true);
            $custom = collect(array_merge($prior, $custom))->unique(fn ($v) => mb_strtolower($v))->values()->all();
        }
        if (count($custom) > 30) {
            throw ValidationException::withMessages(['labels'=>'A lead can have up to 30 custom tags.']);
        }
        $query->update(['workflow_status_id'=>$status, 'labels'=>json_encode($custom, JSON_THROW_ON_ERROR)]);
    }

    public static function options(int $workspace): array
    {
        // Skip empty arrays before expanding them, especially on large imports.
        $options = DB::table('workflow_statuses')->where('workspace_id', $workspace)->where('scope','contact')->pluck('name');
        foreach (['sendportal_subscribers','sendportal_tags'] as $table) {
            $options = $options->concat(DB::table($table)->where('workspace_id', $workspace)
                ->whereRaw("labels <> '[]'::jsonb")->selectRaw('distinct jsonb_array_elements_text(labels) as label')->pluck('label'));
        }
        return collect([...LeadQualification::OPTIONS, ...self::TYPES])->values()->concat($options)
            ->unique(fn ($v) => mb_strtolower($v))->values()->all();
    }

    public static function filter(Builder $query, int $workspace, array $data, string $kind = 'leads'): Builder
    {
        $lists = $data['filter_lists'] ?? [];
        $tags = $data['filter_tags'] ?? [];
        if (!$lists && !$tags) return $query;
        validator($data, [
            'filter_lists'=>'array|max:200', 'filter_lists.*'=>'integer|min:1',
            'filter_tags'=>'array|max:32', 'filter_tags.*'=>'string|max:100', 'tag_mode'=>'in:any,all',
        ])->validate();
        $members = DB::table('sendportal_tag_subscriber as link')
            ->join('sendportal_tags as l','link.tag_id','=','l.id')
            ->where('l.workspace_id',$workspace)->select('link.subscriber_id');
        if ($kind === 'campaign') $members->where('l.purpose','!=','cold');
        if ($lists) {
            $members->whereIn('l.id',$lists);
            $query->whereIn('sendportal_subscribers.id', clone $members);
            if ($kind === 'outreach') {
                $query->where(function ($q) use ($members) {
                    foreach (['cold'=>true, 'newsletter'=>false] as $purpose => $cold) {
                        $q->orWhere(fn ($subset) => $subset->where('outreach_only',$cold)
                            ->whereIn('sendportal_subscribers.id', (clone $members)->whereIn('l.purpose',['mixed',$purpose])));
                    }
                });
            }
        }
        $query->where(function ($group) use ($workspace,$members,$tags,$data) {
            foreach ($tags as $tag) {
                $method = ($data['tag_mode'] ?? 'any') === 'all' ? 'where' : 'orWhere';
                $group->$method(function ($match) use ($workspace,$members,$tag) {
                    $key = mb_strtolower(trim($tag));
                    if (in_array($key,['cold outreach','newsletter'],true)) {
                        $match->whereNull('unsubscribed_at')->where('outreach_only',$key === 'cold outreach');
                        return;
                    }
                    $match->whereIn('workflow_status_id', DB::table('workflow_statuses')
                        ->where('workspace_id',$workspace)->where('scope','contact')->whereRaw('lower(name) = ?',[$key])->select('id'))
                        ->orWhereRaw('exists (select 1 from jsonb_array_elements_text(sendportal_subscribers.labels) t where lower(t) = ?)',[$key])
                        ->orWhereIn('sendportal_subscribers.id', (clone $members)
                            ->whereRaw('exists (select 1 from jsonb_array_elements_text(l.labels) t where lower(t) = ?)',[$key]));
                });
            }
        });
        return $query;
    }
}
