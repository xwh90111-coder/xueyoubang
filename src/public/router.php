<?php

/**
 * PHP 内置服务器路由脚本
 * 将 .htaccess 的 URL 重写逻辑用 PHP 实现
 */

$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

// 如果请求的是真实存在的文件，直接返回
$publicPath = __DIR__ . $path;
if ($path !== '/' && file_exists($publicPath) && is_file($publicPath)) {
    // 允许直接访问 assets 目录下的静态文件
    if (str_starts_with($path, '/assets/')) {
        return false;
    }
    return false;
}

// 所有其他请求交给 index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
