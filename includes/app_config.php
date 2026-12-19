<?php
// App name for this installation, read from APP_NAME in the .env file in the project root.
// The same code runs for several academies; only .env differs. Without .env the name is QUIDEI.

if (!function_exists('app_env')) {
    function app_env(string $key, string $default = ''): string
    {
        static $values = null;
        if ($values === null) {
            $values = [];
            $file = dirname(__DIR__) . '/.env';
            $lines = is_readable($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
            foreach ($lines ?: [] as $line) {
                $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line));
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$name, $value] = array_map('trim', explode('=', $line, 2));
                if (preg_match('/^(["\'])(.*)\1$/', $value, $m)) {
                    $value = $m[2];
                }
                $values[$name] = $value;
            }
        }
        return ($values[$key] ?? '') !== '' ? $values[$key] : $default;
    }

    // App name made safe for download file names, e.g. "QUIDEI" gives "Quidei".
    function app_file_name(): string
    {
        $name = trim(preg_replace('/[^A-Za-z0-9]+/', '_', APP_NAME), '_');
        return $name !== '' ? ucfirst(strtolower($name)) : 'Export';
    }
}

if (!defined('APP_NAME')) {
    define('APP_NAME', app_env('APP_NAME', 'QUIDEI'));
}
