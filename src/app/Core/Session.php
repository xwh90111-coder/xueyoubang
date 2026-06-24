<?php

namespace App\Core;

/**
 * Session管理类
 *
 * 提供Session操作和Flash消息功能
 */
class Session
{
    private static bool $started = false;

    /**
     * 启动Session
     */
    public static function start(): void
    {
        if (!self::$started && session_status() === PHP_SESSION_NONE) {
            session_start();
            self::$started = true;
        }
    }

    /**
     * 获取Session值
     */
    public static function get(string $key, $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * 设置Session值
     */
    public static function put(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * 检查Session键是否存在
     */
    public static function has(string $key): bool
    {
        self::start();
        return isset($_SESSION[$key]);
    }

    /**
     * 删除Session值
     */
    public static function forget(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * 获取并删除Session值
     */
    public static function pull(string $key, $default = null): mixed
    {
        $value = self::get($key, $default);
        self::forget($key);
        return $value;
    }

    /**
     * 清空所有Session
     */
    public static function flush(): void
    {
        self::start();
        $_SESSION = [];
    }

    /**
     * 销毁Session
     */
    public static function destroy(): void
    {
        self::start();
        session_destroy();
        self::$started = false;
    }

    /**
     * 重新生成Session ID
     */
    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    // ─── Flash消息 ──────────────────────────────────────────

    /**
     * 初始化Flash（每次请求开始时调用，将上一轮的new变为old）
     */
    public static function ageFlash(): void
    {
        self::start();
        // 把上一轮设置的 flash_new 移到 flash_old（本轮可读）
        $_SESSION['_flash_old'] = $_SESSION['_flash_new'] ?? [];
        // 清空 flash_new，等待本轮设置
        $_SESSION['_flash_new'] = [];
    }

    /**
     * 设置Flash消息（一次性消息，仅在下一次请求中可见）
     */
    public static function flash(string $key, mixed $value): void
    {
        self::start();
        if (!isset($_SESSION['_flash_new'])) {
            $_SESSION['_flash_new'] = [];
        }
        $_SESSION['_flash_new'][$key] = $value;
    }

    /**
     * 设置成功消息
     */
    public static function success(string $message): void
    {
        self::flash('success', $message);
    }

    /**
     * 设置错误消息
     */
    public static function error(string $message): void
    {
        self::flash('error', $message);
    }

    /**
     * 设置警告消息
     */
    public static function warning(string $message): void
    {
        self::flash('warning', $message);
    }

    /**
     * 设置信息消息
     */
    public static function info(string $message): void
    {
        self::flash('info', $message);
    }

    /**
     * 获取Flash消息（读的是上一轮设置的）
     */
    public static function getFlash(string $key = null): mixed
    {
        self::start();
        if ($key === null) {
            return $_SESSION['_flash_old'] ?? [];
        }
        return $_SESSION['_flash_old'][$key] ?? null;
    }

    /**
     * 清除所有Flash消息
     */
    public static function clearFlash(): void
    {
        self::start();
        $_SESSION['_flash_old'] = [];
        $_SESSION['_flash_new'] = [];
    }

    /**
     * 保留Flash到再下一次请求
     */
    public static function reflash(): void
    {
        self::start();
        // 把当前old合并到new中，再保留一轮
        if (!empty($_SESSION['_flash_old'])) {
            $_SESSION['_flash_new'] = array_merge($_SESSION['_flash_new'] ?? [], $_SESSION['_flash_old']);
        }
    }

    // ─── 用户认证快捷方法 ────────────────────────────────────

    /**
     * 设置当前登录用户
     */
    public static function login(array $user): void
    {
        self::put('user_id', $user['id']);
        self::put('user_nickname', $user['nickname']);
        self::put('user_avatar', $user['avatar'] ?? null);
        self::put('user_verification_level', $user['verification_level'] ?? 0);
        self::put('user_credit_score', $user['credit_score'] ?? 60);
        self::regenerate(); // 登录后重新生成Session ID防止固定攻击
    }

    /**
     * 退出登录
     */
    public static function logout(): void
    {
        self::flush();
        self::destroy();
    }

    /**
     * 检查是否已登录
     */
    public static function isLoggedIn(): bool
    {
        return self::has('user_id');
    }

    /**
     * 获取当前登录用户ID
     */
    public static function userId(): ?int
    {
        return self::get('user_id');
    }

    /**
     * 获取当前用户信息
     */
    public static function user(): ?array
    {
        if (!self::isLoggedIn()) {
            return null;
        }
        return [
            'id'                  => self::get('user_id'),
            'nickname'            => self::get('user_nickname'),
            'avatar'              => self::get('user_avatar'),
            'verification_level'  => self::get('user_verification_level'),
            'credit_score'        => self::get('user_credit_score'),
        ];
    }
}
