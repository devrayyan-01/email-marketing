<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LeadGeography
{
    /** Reference coordinates from Google DSPL canonical countries and Natural Earth 1:110m. */
    public static function countries(): array
    {
        static $countries;
        return $countries ??= json_decode(file_get_contents(resource_path('data/countries.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    private static function aliases(): array
    {
        static $lookup;
        if ($lookup === null) {
            $lookup = ['uk' => 'GB', 'u.k.' => 'GB', 'usa' => 'US', 'u.s.' => 'US', 'united states of america' => 'US'];
            foreach (self::countries() as $code => $country) {
                foreach ([$code, $country['name'], $country['iso3'] ?? $code] as $alias) {
                    $lookup[mb_strtolower($alias)] = $code;
                }
            }
        }
        return $lookup;
    }

    public static function code(?string $value): ?string
    {
        return self::aliases()[mb_strtolower(trim($value ?? ''))] ?? null;
    }

    public static function leads(int $workspace, string $code)
    {
        return DB::table('sendportal_subscribers')->where('workspace_id', $workspace)
            ->whereIn(DB::raw("lower(trim(coalesce(nullif(meta->>'country_code',''), meta->>'country')))"),
                array_keys(self::aliases(), $code, true))
            ->orderBy('id')->simplePaginate(4, ['id', 'first_name', 'last_name', 'email']);
    }

    public static function validateCountry(mixed $value): ?string
    {
        if ($value === null || $value === '') return null;
        $code = is_string($value) ? self::code($value) : null;
        if (!$code) throw ValidationException::withMessages(['country' => 'Choose a country or use its two-letter code.']);
        return $code;
    }

    public static function storeCountry(int $workspace, string $email, ?string $code): void
    {
        // Merge this field atomically while preserving other subscriber metadata.
        DB::update("UPDATE sendportal_subscribers
            SET meta = (coalesce(meta, '{}'::jsonb) - 'country' - 'country_code') ||
                jsonb_strip_nulls(jsonb_build_object('country_code', cast(? as text))), updated_at = now()
            WHERE workspace_id = ? AND email = ?", [$code, $workspace, $email]);
    }

    public static function summary(int $workspace): array
    {
        $messages = DB::table('sendportal_messages')->where('workspace_id', $workspace)
            ->selectRaw('subscriber_id, count(sent_at) AS sent, count(*) FILTER (WHERE sent_at IS NOT NULL AND delivered_at IS NOT NULL) AS delivered')
            ->groupBy('subscriber_id');
        $rows = DB::table('sendportal_subscribers AS s')->where('s.workspace_id', $workspace)
            ->leftJoinSub($messages, 'm', 'm.subscriber_id', '=', 's.id')
            ->selectRaw("coalesce(nullif(s.meta->>'country_code',''), s.meta->>'country') AS location,
                count(*) AS leads, coalesce(sum(m.sent),0) AS sent, coalesce(sum(m.delivered),0) AS delivered")
            ->groupBy('location')->get();
        $places = [];
        $unknown = 0;
        foreach ($rows as $row) {
            $code = self::code($row->location);
            if (!$code) {
                $unknown += (int) $row->leads;
                continue;
            }
            $places[$code] ??= self::countries()[$code] + ['code' => $code, 'leads' => 0, 'sent' => 0, 'delivered' => 0];
            foreach (['leads', 'sent', 'delivered'] as $metric) $places[$code][$metric] += (int) $row->$metric;
        }
        uasort($places, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        return ['countries' => $places, 'unknown' => $unknown];
    }
}
