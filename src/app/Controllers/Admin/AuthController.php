<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class AuthController extends Controller
{
    public function loginForm(): string
    {
        Session::start();
        return \App\Core\View::render('admin/login', [
            'title'       => '后台登录',
            'layout'      => null,
            'flash_error' => Session::getFlash('error'),
        ], false);
    }

    public function login(): void
    {
        $account  = $this->request->input('account');
        $password = $this->request->input('password');

        if (empty($account) || empty($password)) {
            Session::flash('error', '请输入账号和密码');
            $this->redirect('/admin/login');
            return;
        }

        $user = $this->db()->queryOne(
            'SELECT * FROM users WHERE (student_id=:a OR email=:b) AND is_admin=1',
            ['a' => $account, 'b' => $account]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            Session::flash('error', '账号或密码错误');
            $this->redirect('/admin/login');
            return;
        }

        Session::put('admin_id', $user['id']);
        Session::put('admin_name', $user['nickname']);
        Session::regenerate();
        $this->redirect('/admin/dashboard');
    }

    public function logout(): void
    {
        Session::forget('admin_id');
        Session::forget('admin_name');
        Session::flash('success', '已退出后台');
        $this->redirect('/admin/login');
    }
}
