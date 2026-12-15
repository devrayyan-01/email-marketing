<?php

namespace App\Support;

final class TablePageSize
{
    public const ROWS = 100;

    public static function forRequest(int $default = 15): int
    {
        $request = request();
        if (!$request->isMethod('GET') || $request->is('api/*') || $request->routeIs('api.*', '*.api.*') || $request->expectsJson()) {
            return $default;
        }
        // Browser pages have stable record boundaries. Resizing changes the
        // scroll area only, including for links from the old viewport pager.
        return self::ROWS;
    }
}
