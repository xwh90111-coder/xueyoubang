<?php

/**
 * 应用配置文件
 */
return [
    'name' => getenv('APP_NAME', '学友帮'),
    'env'  => getenv('APP_ENV', 'development'),
    'debug'=> getenv('APP_DEBUG', 'true') === 'true',
    'url'  => getenv('APP_URL', 'http://localhost'),

    // 系统配置
    'platform' => [
        'commission_rate'       => (int) getenv('PLATFORM_COMMISSION', 5),     // 平台佣金比例(%)
        'default_credit_score'  => (int) getenv('DEFAULT_CREDIT_SCORE', 60),   // 默认信用分
        'new_user_bonus'        => (int) getenv('NEW_USER_BONUS', 50),         // 新用户赠送学友币
        'task_expire_hours'     => (int) getenv('TASK_EXPIRE_HOURS', 24),      // 委托超时小时数
        'auto_confirm_hours'    => (int) getenv('AUTO_CONFIRM_HOURS', 24),     // 自动确认小时数
        'arbitration_accept_hours' => (int) getenv('ARBITRATION_ACCEPT_HOURS', 12), // 仲裁建议接受小时数
        'review_auto_days'      => (int) getenv('REVIEW_AUTO_DAYS', 7),        // 自动评价天数
        'draft_expire_days'     => (int) getenv('DRAFT_EXPIRE_DAYS', 30),      // 草稿过期天数
    ],

    // 委托限制配置（按用户身份等级）
    'task_limits' => [
        0 => ['max_active' => 0,  'max_frozen' => 0],      // 未验证
        1 => ['max_active' => 1,  'max_frozen' => 100],     // 基础验证
        2 => ['max_active' => 3,  'max_frozen' => 300],     // 实名认证
        3 => ['max_active' => 5,  'max_frozen' => 500],     // 优质用户(信用≥90)
    ],

    // 酬金范围
    'reward_range' => [
        'min' => 5,
        'max' => 500,
    ],

    // 图片上传
    'upload' => [
        'max_size'  => 5 * 1024 * 1024,  // 5MB
        'allowed_types' => ['image/jpeg', 'image/png', 'image/gif'],
        'max_per_task'  => 5,
        'max_per_evidence' => 9,
    ],
];
