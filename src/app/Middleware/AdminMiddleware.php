<?php

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;

/**
 * 管理员权限中间件
 *
 * 确保当前用户是管理员
 */
class AdminMiddleware
{
    public function handle(Request $request, callable $next): mixed
    {
        // 后台登录页不需要管理员权限
        $path = $request->path();
        if (str_ends_with($path, '/admin/login') || $path === '/admin/login') {
            return $next($request);
        }

        // 检查管理员登录状态
        if (!Session::has('admin_id')) {
            Session::flash('error', '请先登录后台管理系统');
            header('Location: /admin/login');
            exit;
        }

        return $next($request);
    }
}
