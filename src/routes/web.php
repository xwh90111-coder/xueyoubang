<?php

use App\Core\Router;

/** @var Router $router */

// ── 首页 ──
$router->get('/', 'HomeController@index');
$router->post('/switch-role', 'HomeController@switchRole');

// ── 认证 ──
$router->get('/login', 'AuthController@loginForm');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@registerForm');
$router->post('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout');
$router->get('/verify-email', 'AuthController@verifyEmailForm');
$router->post('/verify-email', 'AuthController@verifyEmail');
$router->post('/send-verify-code', 'AuthController@sendVerifyCode');
$router->get('/forgot-password', 'AuthController@forgotPasswordForm');
$router->post('/forgot-password', 'AuthController@forgotPassword');
$router->get('/reset-password', 'AuthController@resetPasswordForm');
$router->post('/reset-password', 'AuthController@resetPassword');

// ── 用户中心 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/profile', 'UserController@profile');
    $router->post('/profile', 'UserController@updateProfile');
    $router->get('/profile/{id}', 'UserController@show');
    $router->post('/profile/avatar', 'UserController@uploadAvatar');
    $router->get('/profile/password', 'UserController@passwordForm');
    $router->post('/profile/password', 'UserController@updatePassword');
    $router->post('/verify/student-card', 'UserController@uploadStudentCard');
    $router->get('/skills', 'UserController@skillsForm');
    $router->post('/skills', 'UserController@updateSkills');
    $router->post('/skills/certify', 'UserController@certifySkill');
    $router->get('/follows', 'UserController@follows');
    $router->post('/follow/{id}', 'UserController@follow');
    $router->delete('/follow/{id}', 'UserController@unfollow');
    $router->get('/blacklist', 'UserController@blacklist');
    $router->post('/blacklist/{id}', 'UserController@addToBlacklist');
    $router->delete('/blacklist/{id}', 'UserController@removeFromBlacklist');
});

// ── 委托 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/tasks/create', 'TaskController@create');
    $router->post('/tasks', 'TaskController@store');
    $router->get('/tasks/draft', 'TaskController@drafts');
    $router->get('/tasks/draft/{id}', 'TaskController@editDraft');
    $router->post('/tasks/save-draft', 'TaskController@saveDraft');
    $router->get('/tasks/templates', 'TaskController@templates');
    $router->post('/tasks/templates', 'TaskController@saveTemplate');
    $router->delete('/tasks/templates/{id}', 'TaskController@deleteTemplate');
    $router->get('/tasks/templates/{id}/load', 'TaskController@loadTemplate');
    $router->get('/my-tasks', 'TaskController@myTasks');
    $router->get('/tasks/{id}', 'TaskController@show');
    $router->get('/tasks/{id}/edit', 'TaskController@edit');
    $router->put('/tasks/{id}', 'TaskController@update');
    $router->post('/tasks/{id}/cancel', 'TaskController@cancel');
    $router->get('/hall', 'TaskController@hall');
    $router->post('/tasks/{id}/accept', 'TaskController@accept');
    $router->post('/tasks/{id}/apply', 'TaskController@apply');
    $router->get('/tasks/{id}/applications', 'TaskController@applications');
    $router->post('/tasks/{id}/applications/{applicationId}/confirm', 'TaskController@confirmHelper');
    $router->get('/my-orders', 'TaskController@myOrders');
    $router->get('/tasks/{id}/submit', 'TaskController@submitForm');
    $router->post('/tasks/{id}/submit', 'TaskController@submitEvidence');
    $router->post('/tasks/{id}/abandon', 'TaskController@abandon');
    $router->get('/tasks/{id}/verify', 'TaskController@verifyForm');
    $router->post('/tasks/{id}/confirm', 'TaskController@confirmPayment');
});

// ── 钱包 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/wallet', 'WalletController@index');
    $router->get('/wallet/transactions', 'WalletController@transactions');
});

// ── 私信 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/messages', 'MessageController@index');
    $router->get('/messages/{userId}', 'MessageController@conversation');
    $router->post('/messages/{userId}', 'MessageController@send');
    $router->get('/messages/unread-count', 'MessageController@unreadCount');
});

// ── 评价 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/reviews', 'ReviewController@index');
    $router->get('/tasks/{id}/review', 'ReviewController@create');
    $router->post('/tasks/{id}/review', 'ReviewController@store');
    $router->post('/reviews/{id}/appeal', 'ReviewController@appeal');
});

// ── 仲裁 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/tasks/{id}/arbitration', 'ArbitrationController@create');
    $router->post('/tasks/{id}/arbitration', 'ArbitrationController@store');
    $router->get('/arbitration/{id}', 'ArbitrationController@show');
    $router->post('/arbitration/{id}/accept-suggestion', 'ArbitrationController@acceptSuggestion');
    $router->post('/arbitration/{id}/reject-suggestion', 'ArbitrationController@rejectSuggestion');
});

// ── 通知 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/notifications', 'NotificationController@index');
    $router->post('/notifications/{id}/read', 'NotificationController@markRead');
    $router->post('/notifications/read-all', 'NotificationController@markAllRead');
    $router->get('/notifications/preferences', 'NotificationController@preferences');
    $router->post('/notifications/preferences', 'NotificationController@updatePreferences');
});

// ── 帮助 ──
$router->get('/help', 'HelpController@index');
$router->get('/help/{page}', 'HelpController@show');
$router->post('/feedback', 'HelpController@feedback');

// ── 仪表盘 ──
$router->group(['middleware' => [\App\Middleware\AuthMiddleware::class]], function (Router $router) {
    $router->get('/dashboard', 'DashboardController@index');
});

// ── 后台管理 ──
$router->group(['prefix' => 'admin', 'middleware' => [\App\Middleware\AdminMiddleware::class]], function (Router $router) {
    $router->get('/login', 'Admin\AuthController@loginForm');
    $router->post('/login', 'Admin\AuthController@login');
    $router->post('/logout', 'Admin\AuthController@logout');
    $router->get('/', 'Admin\DashboardController@index');
    $router->get('/dashboard', 'Admin\DashboardController@index');

    // 用户管理（固定路径必须在 {id} 之前）
    $router->get('/users', 'Admin\UserController@index');
    $router->post('/users/skills/verify', 'Admin\UserController@verifySkill');
    $router->get('/users/{id}', 'Admin\UserController@show');
    $router->post('/users/{id}/verify', 'Admin\UserController@verify');
    $router->post('/users/{id}/credit', 'Admin\UserController@adjustCredit');
    $router->post('/users/{id}/ban', 'Admin\UserController@ban');
    $router->post('/users/{id}/unban', 'Admin\UserController@unban');
    $router->post('/users/{id}/toggle-admin', 'Admin\UserController@toggleAdmin');

    // 委托管理
    $router->get('/tasks', 'Admin\TaskController@index');
    $router->get('/tasks/{id}', 'Admin\TaskController@show');
    $router->post('/tasks/{id}/remove', 'Admin\TaskController@remove');
    $router->post('/tasks/{id}/restore', 'Admin\TaskController@restore');

    // 仲裁管理
    $router->get('/arbitrations', 'Admin\ArbitrationController@index');
    $router->get('/arbitrations/{id}', 'Admin\ArbitrationController@show');
    $router->post('/arbitrations/{id}/rule', 'Admin\ArbitrationController@rule');

    // 资金管理
    $router->get('/finances', 'Admin\FinanceController@index');
    $router->get('/finances/transactions', 'Admin\FinanceController@transactions');
    $router->post('/finances/adjust', 'Admin\FinanceController@adjust');

    // 评价管理
    $router->get('/reviews', 'Admin\ReviewController@index');
    $router->get('/reviews/appeals', 'Admin\ReviewController@appeals');
    $router->post('/reviews/appeals/{id}/handle', 'Admin\ReviewController@handleAppeal');
    $router->post('/reviews/{id}/delete', 'Admin\ReviewController@delete');

    // 公告
    $router->get('/announcements', 'Admin\AnnouncementController@index');
    $router->post('/announcements', 'Admin\AnnouncementController@store');
    $router->get('/announcements/{id}/edit', 'Admin\AnnouncementController@edit');
    $router->put('/announcements/{id}', 'Admin\AnnouncementController@update');
    $router->delete('/announcements/{id}', 'Admin\AnnouncementController@delete');

    // 分类
    $router->get('/categories', 'Admin\CategoryController@index');
    $router->post('/categories', 'Admin\CategoryController@store');
    $router->put('/categories/{id}', 'Admin\CategoryController@update');
    $router->delete('/categories/{id}', 'Admin\CategoryController@delete');

    // 系统设置
    $router->get('/settings', 'Admin\SettingController@index');
    $router->post('/settings', 'Admin\SettingController@update');
});
