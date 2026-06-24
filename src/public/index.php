<?php

/**
 * 学友帮 - 校园委托交易平台
 * 前端入口文件
 *
 * 所有HTTP请求都通过此文件进入系统
 */

// 加载引导文件
require_once dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Request;
use App\Core\Router;
use App\Core\View;

// 初始化视图
View::init();

// 创建请求对象
$request = new Request();

// 加载路由
$router = new Router();
require_once dirname(__DIR__) . '/routes/web.php';

// 分发请求
try {
    $response = $router->dispatch($request);

    if ($response !== null) {
        if (is_string($response)) {
            echo $response;
        } elseif (is_array($response)) {
            View::json($response);
        }
    }
} catch (\App\Core\ValidationException $e) {
    // 表单验证失败
    if ($request->isAjax()) {
        View::json(['success' => false, 'errors' => $e->getErrors()], 422);
    } else {
        // 把验证错误数组转成字符串存入flash
        $messages = [];
        foreach ($e->getErrors() as $field => $errs) {
            $messages[] = implode('; ', $errs);
        }
        \App\Core\Session::flash('error', implode('<br>', $messages));
        \App\Core\Session::put('_old_input', $request->all());

        // 返回上一页
        $referer = $request->previousUrl() ?: '/';
        header('Location: ' . $referer);
        exit;
    }
} catch (\Throwable $e) {
    // 异常处理
    if (app_config('debug')) {
        echo '<h1>系统错误</h1>';
        echo '<pre>' . $e->getMessage() . '</pre>';
        echo '<p>File: ' . $e->getFile() . ':' . $e->getLine() . '</p>';
        echo '<pre>' . $e->getTraceAsString() . '</pre>';
    } else {
        http_response_code(500);
        if (file_exists(VIEW_PATH . '/errors/500.php')) {
            include VIEW_PATH . '/errors/500.php';
        } else {
            echo '<h1>500 - 服务器内部错误</h1>';
        }
    }
}
