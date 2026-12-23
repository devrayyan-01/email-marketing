<?php

declare(strict_types=1);

namespace App\Services\Audience;

use App\Outreach\EnrollRecipients;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Sendportal\Base\Models\Subscriber;

final class RecipientPicker
{
    public static function matches(int $workspace, array $data, string $kind, string $search = '', ?int $sequence = null): Builder
    {
        $query = $kind === 'campaign' ? NewsletterAudience::eligible($workspace)
            : \App\Services\LeadRepository::primary(Subscriber::query())->where('workspace_id', $workspace);
        if ($kind === 'outreach') {
            abort_unless(DB::table('outreach_sequences')->where('workspace_id',$workspace)->where('id',$sequence)->exists(), 404);
            $query->whereIn('id', app(EnrollRecipients::class)->eligibleSubscribers($workspace, $sequence)->select('sendportal_subscribers.id'));
        }
        self::search($query, $search);
        return AudienceTags::filter($query, $workspace, $data, $kind);
    }

    private static function search(Builder $query, string $search): void
    {
        if (trim($search) === '') return;
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($search))).'%';
        $query->whereRaw("lower(concat_ws(' ', first_name, last_name, email)) like ? escape '!'", [$pattern]);
    }

    public static function selected(int $workspace, array $data, string $kind, ?int $sequence = null): Builder
    {
        validator($data, [
            'all_matches'=>'boolean', 'match_query'=>'nullable|string|max:255',
            'except_ids'=>'array', 'except_ids.*'=>'integer|min:1',
            'lead_ids'=>'array', 'lead_ids.*'=>'integer|min:1',
        ])->validate();
        $query = self::matches($workspace, $data, $kind, '', $sequence);
        return self::applySelection($query, $data);
    }

    // Raw workspace population for counts only. Delivery always goes through selected().
    public static function campaignPopulation(int $workspace, array $data): Builder
    {
        $scope = \App\Services\LeadRepository::primary(Subscriber::query())->where('workspace_id',$workspace);
        return self::applySelection(AudienceTags::filter($scope,$workspace,$data,'campaign'),$data);
    }

    private static function applySelection(Builder $query, array $data): Builder
    {
        if ($data['all_matches'] ?? false) {
            $query->where(function (Builder $match) use ($data) {
                if (trim($data['match_query'] ?? '') === '') return;
                self::search($match, $data['match_query']);
                $match->orWhereIn('id', $data['lead_ids'] ?? []);
            })->whereNotIn('id',$data['except_ids'] ?? []);
        } elseif (!empty($data['lead_ids'])) {
            $query->whereIn('id', $data['lead_ids']);
        } else {
            throw ValidationException::withMessages(['lead_ids'=>'Select recipients or use Select all.']);
        }
        return $query;
    }
}
