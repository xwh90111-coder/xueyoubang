<?php

/**
 * 全局辅助函数
 */

use App\Core\Database;
use App\Core\Session;
use App\Core\View;

if (!function_exists('app_config')) {
    /**
     * 获取应用配置
     */
    function app_config(string $key = null, $default = null): mixed
    {
        static $config = null;
        if ($config === null) {
            $config = require CONFIG_PATH . '/app.php';
        }
        if ($key === null) {
            return $config;
        }
        $keys = explode('.', $key);
        $value = $config;
        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }
        return $value;
    }
}

if (!function_exists('db')) {
    /**
     * 获取数据库实例
     */
    function db(): Database
    {
        return Database::getInstance();
    }
}

if (!function_exists('auth_user')) {
    /**
     * 获取当前登录用户信息
     */
    function auth_user(): ?array
    {
        return Session::user();
    }
}

if (!function_exists('auth_id')) {
    /**
     * 获取当前登录用户ID
     */
    function auth_id(): ?int
    {
        return Session::userId();
    }
}

if (!function_exists('is_logged_in')) {
    /**
     * 是否已登录
     */
    function is_logged_in(): bool
    {
        return Session::isLoggedIn();
    }
}

if (!function_exists('old')) {
    /**
     * 获取上次输入的值（表单回填）
     */
    function old(string $key, $default = ''): mixed
    {
        return $_SESSION['_old_input'][$key] ?? $default;
    }
}

if (!function_exists('csrf_token')) {
    /**
     * 生成CSRF Token
     */
    function csrf_token(): string
    {
        if (!Session::has('csrf_token')) {
            Session::put('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }
}

if (!function_exists('csrf_field')) {
    /**
     * 生成CSRF隐藏表单字段
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
    }
}

if (!function_exists('url')) {
    /**
     * 生成URL
     */
    function url(string $path = ''): string
    {
        $baseUrl = rtrim(app_config('url', 'http://localhost'), '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    /**
     * 生成静态资源URL
     */
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('redirect')) {
    /**
     * 重定向
     */
    function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('back')) {
    /**
     * 返回上一页
     */
    function back(): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        redirect($referer);
    }
}

if (!function_exists('abort')) {
    /**
     * 抛出HTTP错误
     */
    function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        $viewPath = VIEW_PATH . '/errors/' . $code . '.php';
        if (file_exists($viewPath)) {
            include $viewPath;
        } else {
            echo "<h1>{$code}</h1><p>{$message}</p>";
        }
        exit;
    }
}

if (!function_exists('e')) {
    function e(?string $value): string { return View::e($value); }
}

if (!function_exists('task_status_label')) {
    function task_status_label(string $s): string {
        return [
            'draft'=>'📝草稿','pending'=>'⏳待接受','in_progress'=>'🔄进行中','submitted'=>'✅待确认',
            'completed'=>'🎉已完成','cancelled'=>'❌已取消','dispute'=>'⚖纠纷中','expired'=>'⏰已超时',
            'auto_confirmed'=>'✅已确认',
        ][$s] ?? ('📋'.$s);
    }
}

if (!function_exists('credit_level_badge')) {
    function credit_level_badge(?string $level): string {
        return ['excellent'=>'credit-badge credit-excellent','good'=>'credit-badge credit-good',
                'poor'=>'credit-badge credit-poor'][$level??''] ?? 'credit-badge credit-normal';
    }
}

if (!function_exists('credit_level_text')) {
    function credit_level_text(?string $level): string {
        return ['excellent'=>'🏅优秀','good'=>'💎良好','poor'=>'⚠较差'][$level??''] ?? '✅一般';
    }
}

if (!function_exists('tx_type_label')) {
    function tx_type_label(string $t): string {
        return ['freeze'=>'冻结','unfreeze'=>'解冻','payment'=>'收入','refund'=>'退款',
                'commission'=>'佣金','bonus'=>'赠送','adjustment'=>'调整'][$t] ?? $t;
    }
}

if (!function_exists('tx_type_color')) {
    function tx_type_color(string $t): string {
        return ['freeze'=>'warning','unfreeze'=>'info','payment'=>'success',
                'refund'=>'secondary','commission'=>'danger','bonus'=>'primary'][$t] ?? 'light text-dark';
    }
}
