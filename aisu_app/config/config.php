<?php
/**
 * Base configuration. Environment variables take precedence, then
 * config/config.local.php (if it exists) overrides anything defined here.
 */
return [
    'app' => [
        'name'     => 'AISU4India',
        'org'      => 'All India Students Union',
        'parent'   => 'Federation of Indian Youth Association (FIYA)',
        'tagline'  => 'Arise • Awake • Empower',
        'url'      => getenv('APP_URL') ?: '',
        'env'      => getenv('APP_ENV') ?: 'production',
        'timezone' => 'Asia/Kolkata',
        'debug'    => getenv('APP_DEBUG') === '1',
        'key'      => getenv('APP_KEY') ?: 'aisu4india-local-development-key',
    ],
    'db' => [
        'driver'   => getenv('DB_DRIVER') ?: 'mysql',
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_DATABASE') ?: 'aisu4india',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset'  => 'utf8mb4',
        'prefix'   => '',
    ],
    'payments' => [
        'currency' => 'INR',
        'razorpay' => [
            'key_id'         => getenv('RAZORPAY_KEY_ID') ?: '',
            'key_secret'     => getenv('RAZORPAY_KEY_SECRET') ?: '',
            'webhook_secret' => getenv('RAZORPAY_WEBHOOK_SECRET') ?: '',
        ],
    ],
    'mail' => [
        'transport'    => getenv('MAIL_TRANSPORT') ?: 'log',
        'host'         => getenv('MAIL_HOST') ?: '',
        'port'         => (int) (getenv('MAIL_PORT') ?: 587),
        'username'     => getenv('MAIL_USERNAME') ?: '',
        'password'     => getenv('MAIL_PASSWORD') ?: '',
        'encryption'   => getenv('MAIL_ENCRYPTION') ?: 'tls',
        'from_address' => getenv('MAIL_FROM') ?: 'no-reply@aisu4india.org',
        'from_name'    => 'AISU4India',
        'reply_to'     => 'info@aisu4india.org',
    ],
    'security' => [
        'session_name'        => 'AISUSESSID',
        'force_https'         => getenv('APP_ENV') === 'production',
        'login_max_attempts'  => 5,
        'lockout_minutes'     => 15,
        'password_min_length' => 8,
        'upload_max_mb'       => 10,
        'video_max_mb'        => 60,
    ],
    'org' => [
        'email'            => 'info@aisu4india.org',
        'support_email'    => 'support@aisu4india.org',
        'phone'            => '+91 90000 00000',
        'address'          => 'National Office, New Delhi, India',
        'constitution_url' => 'https://drive.google.com/',
        'map_embed'        => 'https://www.google.com/maps?q=New+Delhi&output=embed',
    ],
];
