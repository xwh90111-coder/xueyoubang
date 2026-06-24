<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class CategoryController extends Controller
{
    public function index(): string
    {
        $cats = $this->db()->query(
            'SELECT c.*, p.name as parent_name FROM task_categories c LEFT JOIN task_categories p ON p.id=c.parent_id ORDER BY c.parent_id, c.sort_order'
        );
        return $this->adminView('admin/categories', [
            'title' => '分类管理', 'categories' => $cats, 'currentAdminPage' => 'categories',
        ]);
    }

    public function store(): void
    {
        $this->db()->table('task_categories')->insert([
            'name' => $this->request->input('name'),
            'parent_id' => $this->request->input('parent_id') ?: null,
            'sort_order' => (int) $this->request->input('sort_order', 0),
        ]);
        Session::flash('success', '分类已添加');
        $this->back();
    }

    public function update(int $id): void
    {
        $this->db()->table('task_categories')->where('id', $id)->update([
            'name' => $this->request->input('name'),
            'sort_order' => (int) $this->request->input('sort_order', 0),
            'is_active' => $this->request->input('is_active') ? 1 : 0,
        ]);
        Session::flash('success', '分类已更新');
        $this->back();
    }

    public function delete(int $id): void
    {
        $this->db()->table('task_categories')->where('id', $id)->delete();
        Session::flash('success', '分类已删除');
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
