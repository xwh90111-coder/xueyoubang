<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class AnnouncementController extends Controller
{
    public function index(): string
    {
        $anns = $this->db()->table('announcements')->orderBy('created_at', 'DESC')->get();
        return $this->adminView('admin/announcements', [
            'title' => '公告管理', 'announcements' => $anns, 'currentAdminPage' => 'announcements',
        ]);
    }

    public function store(): void
    {
        $this->db()->table('announcements')->insert([
            'title' => $this->request->input('title'),
            'content' => $this->request->input('content'),
            'category' => $this->request->input('category', 'system'),
            'is_pinned' => $this->request->input('is_pinned') ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Session::flash('success', '公告已发布');
        $this->redirect('/admin/announcements');
    }

    public function edit(int $id): string
    {
        $ann = $this->db()->table('announcements')->find($id);
        return $this->adminView('admin/announcement_edit', [
            'title' => '编辑公告', 'ann' => $ann, 'currentAdminPage' => 'announcements',
        ]);
    }

    public function update(int $id): void
    {
        $this->db()->table('announcements')->where('id', $id)->update([
            'title' => $this->request->input('title'), 'content' => $this->request->input('content'),
            'category' => $this->request->input('category', 'system'),
            'is_pinned' => $this->request->input('is_pinned') ? 1 : 0,
        ]);
        Session::flash('success', '公告已更新');
        $this->redirect('/admin/announcements');
    }

    public function delete(int $id): void
    {
        $this->db()->table('announcements')->where('id', $id)->delete();
        Session::flash('success', '公告已删除');
        $this->back();
    }

    public function adminView(string $tpl, array $data): string
    {
        $data['admin_name'] = Session::get('admin_name');
        $data['flash_success'] = Session::getFlash('success');
        $data['flash_error'] = Session::getFlash('error');
        return \App\Core\View::render($tpl, $data);
    }
}
