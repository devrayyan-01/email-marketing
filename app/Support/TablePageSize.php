<?php

namespace App\Support;

final class TablePageSize
{
    public static function forRequest(int $default = 15): int
    {
        $request = request();
        if (!$request->isMethod('GET') || $request->is('api/*') || $request->routeIs('api.*', '*.api.*') || $request->expectsJson()) {
            return $default;
        }
        return max(1, min(100, $request->integer('per_page', $default)));
    }
}
