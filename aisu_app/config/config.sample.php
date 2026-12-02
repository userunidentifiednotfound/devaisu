<?php
/**
 * AISU4India configuration template.
 *
 * Copy to config.local.php on the server and edit. Values can also be supplied
 * through environment variables (recommended on cPanel via .env or SetEnv).
 */
return [
    'app' => [
        'name'       => 'AISU4India',
        'org'        => 'All India Students Union',
        'parent'     => 'Federation of Indian Youth Association (FIYA)',
        'tagline'    => 'Arise • Awake • Empower',
        // Leave empty to auto-detect from the request.
        'url'        => '',
        'env'        => 'production',
        'timezone'   => 'Asia/Kolkata',
        'debug'      => false,
        'key'        => 'CHANGE-THIS-TO-A-LONG-RANDOM-STRING',
    ],
    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'aisu4india',
        'username' => 'aisu_user',
        'password' => '',
        'charset'  => 'utf8mb4',
        'prefix'   => '',
    ],
    'mail' => [
        'transport'    => 'smtp',      // smtp | log
        'host'         => 'smtp.example.com',
        'port'         => 587,
        'username'     => '',
        'password'     => '',
        'encryption'   => 'tls',       // tls | ssl | none
        'from_address' => 'no-reply@aisu4india.org',
        'from_name'    => 'AISU4India',
        'reply_to'     => 'info@aisu4india.org',
    ],
    'security' => [
        'session_name'        => 'AISUSESSID',
        'force_https'         => true,
        'login_max_attempts'  => 5,
        'lockout_minutes'     => 15,
        'password_min_length' => 8,
        'upload_max_mb'       => 10,
        'video_max_mb'        => 60,
    ],
    'org' => [
        'email'          => 'info@aisu4india.org',
        'support_email'  => 'support@aisu4india.org',
        'phone'          => '+91 90000 00000',
        'address'        => 'National Office, New Delhi, India',
        'constitution_url' => 'https://drive.google.com/',
        'map_embed'      => 'https://www.google.com/maps?q=New+Delhi&output=embed',
    ],
];
