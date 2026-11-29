<?php
declare(strict_types=1);

use App\Core\Config;

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Autoloader: App\Core\Database -> app/core/Database.php (folder huruf kecil, file PascalCase)
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $parts = explode('\\', substr($class, strlen($prefix)));
    $file  = array_pop($parts);
    $dir   = $parts ? strtolower(implode('/', $parts)) . '/' : '';
    $path  = APP_PATH . '/' . $dir . $file . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require APP_PATH . '/core/helpers.php';

// Muat variabel lingkungan dari .env di root project jika tersedia
$envFile = ROOT_PATH . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$name, $value] = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value);
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = substr($value, 1, -1);
            }
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name]    = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

Config::load(APP_PATH . '/config/config.php');

date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Jakarta'));

error_reporting(E_ALL);
ini_set('display_errors', Config::get('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/app.log');

// Global exception handler: detail ke log, klien menerima pesan yang sesuai dengan kondisi error
set_exception_handler(static function (Throwable $e): void {
    $uri   = $_SERVER['REQUEST_URI'] ?? '';
    $isApi = str_contains($uri, '/api/') || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

    if ($e instanceof \App\Core\Exceptions\AppException) {
        if ($isApi) {
            \App\Core\Response::error($e->getMessage(), $e->statusCode(), $e->errors());
        }
        http_response_code($e->statusCode());
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' . $e->statusCode() . ' - Kesalahan</title></head>';
        echo '<body style="font-family:sans-serif;background:#fafaf9;color:#1c1917;padding:2rem;">';
        echo '<h1 style="font-size:1.5rem;font-weight:600;margin-bottom:0.5rem;">' . $e->statusCode() . ' — Terjadi Kesalahan</h1>';
        echo '<p style="color:#78716c;">' . e($e->getMessage()) . '</p>';
        echo '</body></html>';
        exit;
    }

    log_error($e);

    $status  = 500;
    $message = 'Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi.';

    if ($e instanceof \PDOException) {
        [$status, $message] = \App\Core\BaseController::mapPdoException($e);
    }

    if ($isApi) {
        \App\Core\Response::error($message, $status);
    } else {
        http_response_code($status);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' . $status . ' - Kesalahan Server</title></head>';
        echo '<body style="font-family:sans-serif;background:#fafaf9;color:#1c1917;padding:2rem;">';
        echo '<h1 style="font-size:1.5rem;font-weight:600;margin-bottom:0.5rem;">' . $status . ' — Terjadi Kesalahan</h1>';
        echo '<p style="color:#78716c;">' . e($message) . '</p>';
        echo '</body></html>';
        exit;
    }
});

// Jalankan Session hanya untuk request web (bukan CLI)
if (PHP_SAPI !== 'cli') {
    \App\Core\Session::start();
}