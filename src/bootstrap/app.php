<?php

/**
 * 应用引导文件
 *
 * 加载环境变量、自动加载、初始化Session等
 */

// 定义基础路径
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('VIEW_PATH', BASE_PATH . '/resources/views');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');

// 加载环境变量
function loadEnv(string $path): void
{
    $envFile = $path . '/.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, ';') || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key   = trim($key);
                $value = trim($value);
                if (!array_key_exists($key, $_ENV) && getenv($key) === false) {
                    putenv("{$key}={$value}");
                    $_ENV[$key] = $value;
                }
            }
        }
    }
}

// 自定义 getenv 包装
function env(string $key, $default = null): mixed
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

// 加载 .env
loadEnv(BASE_PATH);

// 自动加载
spl_autoload_register(function (string $class): void {
    // App\Core\Database → app/Core/Database.php
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = APP_PATH . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// 加载辅助函数
require_once BASE_PATH . '/app/Helpers/functions.php';

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 设置字符编码 - 确保所有字符串操作使用 UTF-8
mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');
ini_set('default_charset', 'UTF-8');

// 设置错误报告
if (env('APP_DEBUG', 'true') === 'true') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// 启动Session
\App\Core\Session::start();
// Flash消息生命周期：将上一轮设置的flash_new移到flash_old（本轮可读）
\App\Core\Session::ageFlash();
