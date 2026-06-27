<?php

declare(strict_types=1);

return [
    'api_key' => env('SAASHUB_API_KEY'),
    'saas_url' => env('SAASHUB_URL', 'https://api.your-saas.com'),
    'webhook_secret' => env('SAASHUB_WEBHOOK_SECRET'),
    'table_prefix' => 'saashub_',
];