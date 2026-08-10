<?php

declare(strict_types=1);

$envFile = dirname(__DIR__).'/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (!str_starts_with(trim($line), '#') && str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}
function env(string $key, string $default = ''): string
{
    return $_ENV[$key] ?? $default;
}
define('BASE_PATH', dirname(__DIR__));
define('APP_URL', rtrim(env('APP_URL', 'http://localhost:8000'), '/'));
define('UPLOAD_PATH', BASE_PATH.'/storage/uploads');
define('ADVANCE_MONTHS', 2);
define('ADVANCE_HOLD_MINUTES', max(1, (int) env('ADVANCE_HOLD_MINUTES', '5')));
date_default_timezone_set('Asia/Dhaka');
session_name('rentora_session');
session_start();
