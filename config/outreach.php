<?php

declare(strict_types=1);

return [
    // Applied to all workspaces sharing this installation and its sending accounts.
    'daily_limit' => (int) env('OUTREACH_DAILY_LIMIT', 100),
    'minute_limit' => (int) env('OUTREACH_MINUTE_LIMIT', 10),
    'webhook_secret' => env('OUTREACH_WEBHOOK_SECRET', ''),
];
