<?php

namespace App\Core;

/**
 * 基础控制器
 *
 * 所有控制器继承此类，提供常用方法和属性
 */
abstract class Controller
{
    protected Request $request;

    public function __construct()
    {
        $this->request = new Request();
    }

    /**
     * 渲染视图（带布局）
     */
    protected function view(string $template, array $data = []): string
    {
        // 注入当前用户信息到所有视图
        $data['auth'] = Session::user();
        $data['isLoggedIn'] = Session::isLoggedIn();

        // 注入Flash消息
        $data['flash_success'] = Session::getFlash('success');
        $data['flash_error']   = Session::getFlash('error');
        $data['flash_warning'] = Session::getFlash('warning');
        $data['flash_info']    = Session::getFlash('info');

        return View::render($template, $data);
    }

    /**
     * 渲染部分视图（不带布局）
     */
    protected function partial(string $template, array $data = []): string
    {
        return View::partial($template, $data);
    }

    /**
     * JSON响应
     */
    protected function json(array $data, int $status = 200): void
    {
        View::json($data, $status);
        exit;
    }

    /**
     * 成功JSON响应
     */
    protected function jsonSuccess(string $message = '操作成功', array $extra = []): void
    {
        $this->json(array_merge(['success' => true, 'message' => $message], $extra));
    }

    /**
     * 错误JSON响应
     */
    protected function jsonError(string $message = '操作失败', int $status = 400): void
    {
        $this->json(['success' => false, 'message' => $message], $status);
    }

    /**
     * 重定向
     */
    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * 重定向回上一页
     */
    protected function back(): void
    {
        $url = $this->request->previousUrl() ?: '/';
        $this->redirect($url);
    }

    /**
     * 重定向并携带Flash消息
     */
    protected function redirectWith(string $url, string $type, string $message): void
    {
        Session::flash($type, $message);
        $this->redirect($url);
    }

    /**
     * 验证请求数据
     */
    protected function validate(array $rules, array $messages = [], array $attributes = []): array
    {
        return $this->request->validate($rules, $messages, $attributes);
    }

    /**
     * 检查用户是否登录
     */
    protected function requireLogin(): void
    {
        if (!Session::isLoggedIn()) {
            Session::flash('error', '请先登录');
            $this->redirect('/login');
        }
    }

    /**
     * 检查用户是否为管理员
     */
    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if (!Session::get('is_admin')) {
            Session::flash('error', '无权访问');
            $this->redirect('/');
        }
    }

    /**
     * 获取当前登录用户ID
     */
    protected function userId(): ?int
    {
        return Session::userId();
    }

    /**
     * 获取数据库实例
     */
    protected function db(): Database
    {
        return Database::getInstance();
    }
}
