<?php

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;

/**
 * 登录验证中间件
 *
 * 确保用户已登录才能访问受保护的路由
 */
class AuthMiddleware
{
    public function handle(Request $request, callable $next): mixed
    {
        if (!Session::isLoggedIn()) {
            Session::flash('error', '请先登录后再访问');

            // AJAX请求返回JSON
            if ($request->isAjax()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['success' => false, 'message' => '请先登录'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // 保存当前URL用于登录后跳回
            Session::put('intended_url', $request->uri());

            header('Location: /login');
            exit;
        }

        // 检查用户是否被封禁
        $user = db()->table('users')->where('id', Session::userId())->first();
        if ($user && $user['is_banned']) {
            Session::logout();
            Session::flash('error', '您的账号已被封禁' . ($user['banned_reason'] ? '，原因：' . $user['banned_reason'] : ''));
            header('Location: /login');
            exit;
        }

        return $next($request);
    }
}
