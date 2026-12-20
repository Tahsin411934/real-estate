<?php

return [
    'name' => 'Projects',
    'subscription_sms' => [
        'endpoint' => env('SUBSCRIPTION_SMS_ENDPOINT'),
        'token' => env('SUBSCRIPTION_SMS_TOKEN'),
        'sender' => env('SUBSCRIPTION_SMS_SENDER'),
    ],
];
