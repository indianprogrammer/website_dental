<?php
declare(strict_types=1);

return [
    'db_path' => DATA_PATH . '/clinic.sqlite',
    'app_name' => 'Harbour Dental',
    'app_url' => rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/'),
    'admin_session_key' => 'admin_user_id',
    'turnstile_site_key' => getenv('TURNSTILE_SITE_KEY') ?: '',
    'turnstile_secret' => getenv('TURNSTILE_SECRET') ?: '',
    'mail_to' => getenv('CLINIC_NOTIFY_EMAIL') ?: '',
    'cache_ttl' => 300,
    'uploads_url' => '/uploads',
];
