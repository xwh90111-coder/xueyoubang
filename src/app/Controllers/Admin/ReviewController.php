<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class ReviewController extends Controller
{
    public function index(): string
    {
        $page = (int) $this->request->query('page', 1);
        $result = $this->db()->query(
            "SELECT r.*, u1.nickname as reviewer_name, u2.nickname as reviewee_name, t.title as task_title
             FROM reviews r JOIN users u1 ON u1.id=r.reviewer_id JOIN users u2 ON u2.id=r.reviewee_id
             JOIN tasks t ON t.id=r.task_id ORDER BY r.created_at DESC LIMIT 20 OFFSET " . (($page-1)*20)
        );
        return $this->adminView('admin/reviews', [
            'title' => '评价管理', 'reviews' => $result, 'currentAdminPage' => 'reviews',
        ]);
    }

    public function appeals(): string
    {
        $apps = $this->db()->query(
            "SELECT ra.*, r.overall_rating, u.nickname as appellant_name
             FROM review_appeals ra JOIN reviews r ON r.id=ra.review_id JOIN users u ON u.id=ra.appellant_id
             ORDER BY ra.created_at DESC"
        );
        return $this->adminView('admin/review_appeals', [
            'title' => '评价申诉', 'appeals' => $apps, 'currentAdminPage' => 'reviews',
        ]);
    }

    public function handleAppeal(int $id): void
    {
        $action = $this->request->input('action', 'reject');
        $note = $this->request->input('note', '');

        $appeal = $this->db()->table('review_appeals')->find($id);
        if (!$appeal) { Session::flash('error', '申诉不存在'); $this->back(); return; }

        if ($action === 'approve') {
            $this->db()->table('reviews')->where('id', $appeal['review_id'])->delete();
            $this->db()->table('review_appeals')->where('id', $id)->update([
                'status' => 'approved', 'admin_id' => Session::get('admin_id'), 'admin_note' => $note,
                'processed_at' => date('Y-m-d H:i:s'),
            ]);
            Session::flash('success', '申诉通过，评价已删除');
        } else {
            $this->db()->table('review_appeals')->where('id', $id)->update([
                'status' => 'rejected', 'admin_id' => Session::get('admin_id'), 'admin_note' => $note,
                'processed_at' => date('Y-m-d H:i:s'),
            ]);
            Session::flash('success', '申诉已驳回');
        }
        $this->back();
    }

    public function delete(int $id): void
    {
        $this->db()->table('reviews')->where('id', $id)->delete();
        Session::flash('success', '评价已删除');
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
