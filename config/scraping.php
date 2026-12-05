<?php

declare(strict_types=1);

return [
    'default_plan' => 'free',

    'max_target_per_request' => 500,

    'cooldown_seconds' => 60,

    'plans' => [
        'free' => ['label' => 'Free', 'monthly_emails' => 100],
        'pro' => ['label' => 'Pro', 'monthly_emails' => 1000],
        'business' => ['label' => 'Business', 'monthly_emails' => 10000],
        'unlimited' => ['label' => 'Unlimited', 'monthly_emails' => null],
    ],
];