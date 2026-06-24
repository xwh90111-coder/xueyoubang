<?php

namespace App\Controllers;

use App\Core\Controller;

class HelpController extends Controller
{
    public function index(): string
    {
        return $this->view('help/index', ['title' => '帮助中心']);
    }

    public function show(string $page): string
    {
        $pages = ['guide', 'faq', 'rules', 'safety'];
        if (!in_array($page, $pages)) {
            abort(404, '页面不存在');
        }
        return $this->view('help/' . $page, ['title' => match($page) {
            'guide' => '新手指南', 'faq' => '常见问题', 'rules' => '平台规则', 'safety' => '安全提示',
        }]);
    }

    public function feedback(): void
    {
        $content = $this->request->input('content', '');
        if (mb_strlen($content) < 5) {
            \App\Core\Session::flash('error', '反馈内容至少5个字符');
            $this->back();
            return;
        }
        $this->db()->table('feedbacks')->insert([
            'user_id' => \App\Core\Session::userId(),
            'type' => $this->request->input('type', 'other'),
            'content' => $content,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        \App\Core\Session::flash('success', '感谢您的反馈！');
        $this->back();
    }
}
