<?php

return [
    'external' => env('EXTERNAL_DEPLOYMENT', false),
    'policy' => env('DELIVERY_POLICY', '/run/delivery/policy.json'),
    'owner' => env('INITIAL_OWNER_EMAIL'),
];
