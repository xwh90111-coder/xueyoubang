<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class SettingController extends Controller
{
    public function index(): string
    {
        $settings = $this->db()->table('system_settings')->get();
        return $this->adminView('admin/settings', [
            'title' => '系统设置', 'settings' => $settings, 'currentAdminPage' => 'settings',
        ]);
    }

    public function update(): void
    {
        foreach ($this->request->all() as $key => $value) {
            if (in_array($key, ['_token', '_method'])) continue;
            if ($this->db()->table('system_settings')->where('setting_key', $key)->exists()) {
                $this->db()->table('system_settings')->where('setting_key', $key)->update(['setting_value' => $value]);
            }
        }
        Session::flash('success', '设置已保存');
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
