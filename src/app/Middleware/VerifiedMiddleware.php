<?php

namespace App\Middleware;

use App\Core\Request;
use App\Core\Session;

/**
 * 校园身份验证中间件
 *
 * 未完成基础验证（邮箱验证）的用户限制发布/接单
 */
class VerifiedMiddleware
{
    public function handle(Request $request, callable $next): mixed
    {
        if (Session::get('user_verification_level', 0) < 1) {
            if ($request->isAjax()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success' => false,
                    'message' => '请先完成校园邮箱验证后再进行此操作',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            Session::flash('warning', '请先完成校园邮箱验证后再进行此操作');
            header('Location: /profile');
            exit;
        }

        return $next($request);
    }
}
