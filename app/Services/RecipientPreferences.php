<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecipientPreferences
{
    private static function column(string $category): string
    {
        return match ($category) {
            'newsletter' => 'newsletter_enabled',
            'follow_up' => 'follow_up_enabled',
            default => throw new InvalidArgumentException('Unknown recipient preference category.'),
        };
    }

    public static function apply($builder, string $category, string $subscriberTable = 'sendportal_subscribers')
    {
        $column = self::column($category);
        return $builder->whereNotExists(function ($query) use ($column, $subscriberTable): void {
            $query->selectRaw('1')->from('recipient_preferences as rp')
                ->whereColumn('rp.workspace_id', $subscriberTable.'.workspace_id')
                ->whereColumn('rp.subscriber_id', $subscriberTable.'.id')
                ->where('rp.'.$column, false);
        });
    }

    public static function allows(int $workspace, int $subscriber, string $category): bool
    {
        $column = self::column($category);
        $person = DB::table('sendportal_subscribers')->where('workspace_id', $workspace)->where('id', $subscriber)
            ->first(['email', 'unsubscribed_at']);
        if (!$person || $person->unsubscribed_at || DB::table('outreach_suppressions')
            ->where('workspace_id', $workspace)->where('email', strtolower(trim($person->email)))->exists()) return false;
        return !DB::table('recipient_preferences')->where('workspace_id', $workspace)->where('subscriber_id', $subscriber)
            ->where($column, false)->exists();
    }
}
