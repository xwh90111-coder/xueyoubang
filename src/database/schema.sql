-- ═══════════════════════════════════════════════════════════
-- 学友帮 - 校园委托交易平台 数据库初始化脚本
-- 数据库: xueyou_bang
-- 字符集: utf8mb4
-- ═══════════════════════════════════════════════════════════

-- 确保客户端连接使用 utf8mb4，防止导入时中文变问号
SET NAMES utf8mb4;

-- 创建数据库
CREATE DATABASE IF NOT EXISTS `xueyou_bang`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `xueyou_bang`;

-- ═══════════════════════════════════════════════════════════
-- 1. 用户表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(20) UNIQUE COMMENT '学号',
    `nickname` VARCHAR(50) NOT NULL COMMENT '昵称',
    `email` VARCHAR(100) UNIQUE COMMENT '邮箱',
    `phone` VARCHAR(20) UNIQUE COMMENT '手机号',
    `password` VARCHAR(255) NOT NULL COMMENT '密码(bcrypt加密)',
    `avatar` VARCHAR(255) DEFAULT NULL COMMENT '头像路径',
    `gender` TINYINT DEFAULT 0 COMMENT '性别 0未知 1男 2女',
    `department` VARCHAR(100) DEFAULT NULL COMMENT '院系',
    `grade` VARCHAR(20) DEFAULT NULL COMMENT '年级',
    `bio` VARCHAR(500) DEFAULT NULL COMMENT '个人简介',
    `verification_level` TINYINT DEFAULT 0 COMMENT '身份验证 0未验证 1基础验证 2实名认证 3优质用户',
    `student_card_image` VARCHAR(255) DEFAULT NULL COMMENT '学生证照片',
    `credit_score` INT DEFAULT 60 COMMENT '信用分 0-100',
    `credit_level` ENUM('excellent','good','normal','poor') DEFAULT 'normal' COMMENT '信用等级',
    `is_banned` TINYINT DEFAULT 0 COMMENT '是否封禁',
    `banned_reason` VARCHAR(500) DEFAULT NULL COMMENT '封禁原因',
    `banned_until` TIMESTAMP NULL DEFAULT NULL COMMENT '封禁截止时间',
    `is_admin` TINYINT DEFAULT 0 COMMENT '是否管理员',
    `last_login_at` TIMESTAMP NULL DEFAULT NULL COMMENT '最后登录时间',
    `last_login_ip` VARCHAR(50) DEFAULT NULL COMMENT '最后登录IP',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`),
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_credit_score` (`credit_score`),
    INDEX `idx_verification` (`verification_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- ═══════════════════════════════════════════════════════════
-- 2. 邮箱验证码表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `email_verifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(100) NOT NULL COMMENT '邮箱地址',
    `code` VARCHAR(10) NOT NULL COMMENT '验证码',
    `type` VARCHAR(30) NOT NULL COMMENT '类型: register/reset_password/bind',
    `expires_at` TIMESTAMP NOT NULL COMMENT '过期时间',
    `is_used` TINYINT DEFAULT 0 COMMENT '是否已使用',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email_type` (`email`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='邮箱验证码表';

-- ═══════════════════════════════════════════════════════════
-- 3. 用户钱包表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `wallets` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT '用户ID',
    `balance` INT UNSIGNED DEFAULT 0 COMMENT '可用余额(学友币)',
    `frozen_balance` INT UNSIGNED DEFAULT 0 COMMENT '冻结金额(学友币)',
    `total_income` INT UNSIGNED DEFAULT 0 COMMENT '累计收入',
    `total_expense` INT UNSIGNED DEFAULT 0 COMMENT '累计支出',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户钱包表';

-- ═══════════════════════════════════════════════════════════
-- 4. 交易记录表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `transactions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '用户ID',
    `task_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '关联委托ID',
    `type` ENUM('freeze','unfreeze','payment','refund','commission','bonus','adjustment')
        NOT NULL COMMENT '交易类型',
    `amount` INT NOT NULL COMMENT '金额(正收入负支出)',
    `balance_before` INT NOT NULL COMMENT '交易前余额',
    `balance_after` INT NOT NULL COMMENT '交易后余额',
    `description` VARCHAR(500) DEFAULT NULL COMMENT '交易说明',
    `operator_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '操作者ID(管理员调整时)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_time` (`user_id`, `created_at`),
    INDEX `idx_type` (`type`),
    INDEX `idx_task` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='交易记录表';

-- ═══════════════════════════════════════════════════════════
-- 5. 委托分类表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `task_categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL COMMENT '分类名称',
    `icon` VARCHAR(30) DEFAULT NULL COMMENT '图标',
    `parent_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '父分类ID(二级分类)',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `is_active` TINYINT DEFAULT 1 COMMENT '是否启用',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`parent_id`) REFERENCES `task_categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托分类表';

-- ═══════════════════════════════════════════════════════════
-- 6. 委托表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `tasks` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '委托人ID',
    `title` VARCHAR(100) NOT NULL COMMENT '委托标题',
    `category_id` BIGINT UNSIGNED NOT NULL COMMENT '分类ID(二级)',
    `description` TEXT NOT NULL COMMENT '详细描述',
    `reward` INT UNSIGNED NOT NULL COMMENT '酬金(学友币)',
    `deadline` TIMESTAMP NOT NULL COMMENT '截止时间',
    `accept_mode` ENUM('instant','apply') DEFAULT 'instant' COMMENT '接单模式',
    `required_skills` JSON DEFAULT NULL COMMENT '要求技能标签',
    `status` ENUM('draft','pending','in_progress','submitted','completed','cancelled','dispute','expired','auto_confirmed')
        DEFAULT 'draft' COMMENT '委托状态',
    `helper_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '帮手ID',
    `accepted_at` TIMESTAMP NULL DEFAULT NULL COMMENT '接单时间',
    `submitted_at` TIMESTAMP NULL DEFAULT NULL COMMENT '凭证提交时间',
    `completed_at` TIMESTAMP NULL DEFAULT NULL COMMENT '完成时间',
    `cancelled_at` TIMESTAMP NULL DEFAULT NULL COMMENT '取消时间',
    `cancel_reason` VARCHAR(500) DEFAULT NULL COMMENT '取消原因',
    `cancel_by` VARCHAR(20) DEFAULT NULL COMMENT '取消操作者 client/helper/system',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `task_categories`(`id`),
    FOREIGN KEY (`helper_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_status` (`status`),
    INDEX `idx_category` (`category_id`),
    INDEX `idx_deadline` (`deadline`),
    INDEX `idx_user_status` (`user_id`, `status`),
    INDEX `idx_helper_status` (`helper_id`, `status`),
    FULLTEXT INDEX `ft_search` (`title`, `description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托表';

-- ═══════════════════════════════════════════════════════════
-- 7. 委托图片表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `task_images` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `task_id` BIGINT UNSIGNED NOT NULL COMMENT '委托ID',
    `image_path` VARCHAR(255) NOT NULL COMMENT '图片路径',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托图片表';

-- ═══════════════════════════════════════════════════════════
-- 8. 委托模板表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `task_templates` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '用户ID',
    `name` VARCHAR(100) NOT NULL COMMENT '模板名称',
    `title` VARCHAR(100) DEFAULT NULL COMMENT '委托标题',
    `category_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '分类ID',
    `description` TEXT DEFAULT NULL COMMENT '描述',
    `reward` INT UNSIGNED DEFAULT NULL COMMENT '酬金',
    `accept_mode` ENUM('instant','apply') DEFAULT 'instant' COMMENT '接单模式',
    `required_skills` JSON DEFAULT NULL COMMENT '要求技能',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托模板表';

-- ═══════════════════════════════════════════════════════════
-- 9. 接单申请表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `task_applications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `task_id` BIGINT UNSIGNED NOT NULL COMMENT '委托ID',
    `helper_id` BIGINT UNSIGNED NOT NULL COMMENT '申请者ID',
    `reason` VARCHAR(200) NOT NULL COMMENT '申请理由',
    `status` ENUM('pending','accepted','rejected','expired') DEFAULT 'pending' COMMENT '状态',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`helper_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_apply` (`task_id`, `helper_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='接单申请表';

-- ═══════════════════════════════════════════════════════════
-- 10. 完成凭证表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `task_evidences` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `task_id` BIGINT UNSIGNED NOT NULL COMMENT '委托ID',
    `helper_id` BIGINT UNSIGNED NOT NULL COMMENT '提交者ID',
    `description` VARCHAR(500) NOT NULL COMMENT '完成说明',
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '提交时间',
    FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`helper_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='完成凭证表';

-- ═══════════════════════════════════════════════════════════
-- 11. 凭证图片表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `evidence_images` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `evidence_id` BIGINT UNSIGNED NOT NULL COMMENT '凭证ID',
    `image_path` VARCHAR(255) NOT NULL COMMENT '图片路径',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`evidence_id`) REFERENCES `task_evidences`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='凭证图片表';

-- ═══════════════════════════════════════════════════════════
-- 12. 私信表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `messages` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `sender_id` BIGINT UNSIGNED NOT NULL COMMENT '发送者ID',
    `receiver_id` BIGINT UNSIGNED NOT NULL COMMENT '接收者ID',
    `task_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '关联委托ID',
    `content` TEXT NOT NULL COMMENT '消息内容',
    `message_type` ENUM('text','image','system') DEFAULT 'text' COMMENT '消息类型',
    `is_read` TINYINT DEFAULT 0 COMMENT '是否已读',
    `read_at` TIMESTAMP NULL DEFAULT NULL COMMENT '阅读时间',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE SET NULL,
    INDEX `idx_conversation` (`sender_id`, `receiver_id`),
    INDEX `idx_task` (`task_id`),
    INDEX `idx_receiver_read` (`receiver_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='私信表';

-- ═══════════════════════════════════════════════════════════
-- 13. 评价表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `reviews` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `task_id` BIGINT UNSIGNED NOT NULL COMMENT '委托ID',
    `reviewer_id` BIGINT UNSIGNED NOT NULL COMMENT '评价者ID',
    `reviewee_id` BIGINT UNSIGNED NOT NULL COMMENT '被评价者ID',
    -- 委托人评价帮手
    `quality_rating` TINYINT DEFAULT NULL COMMENT '完成质量 1-5',
    `attitude_rating` TINYINT DEFAULT NULL COMMENT '沟通态度 1-5',
    `punctuality_rating` TINYINT DEFAULT NULL COMMENT '守时程度 1-5',
    -- 帮手评价委托人
    `accuracy_rating` TINYINT DEFAULT NULL COMMENT '描述准确 1-5',
    `payment_rating` TINYINT DEFAULT NULL COMMENT '付款及时 1-5',
    -- 共有
    `overall_rating` TINYINT NOT NULL COMMENT '总体评分 1-5',
    `content` VARCHAR(500) DEFAULT NULL COMMENT '文字评价',
    `is_anonymous` TINYINT DEFAULT 1 COMMENT '是否匿名展示',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewee_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_review` (`task_id`, `reviewer_id`, `reviewee_id`),
    INDEX `idx_reviewee` (`reviewee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价表';

-- ═══════════════════════════════════════════════════════════
-- 14. 评价申诉表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `review_appeals` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `review_id` BIGINT UNSIGNED NOT NULL COMMENT '评价ID',
    `appellant_id` BIGINT UNSIGNED NOT NULL COMMENT '申诉人ID',
    `reason` VARCHAR(500) NOT NULL COMMENT '申诉理由',
    `evidence` JSON DEFAULT NULL COMMENT '证据图片路径',
    `status` ENUM('pending','approved','rejected') DEFAULT 'pending' COMMENT '状态',
    `admin_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '处理管理员ID',
    `admin_note` VARCHAR(500) DEFAULT NULL COMMENT '处理备注',
    `processed_at` TIMESTAMP NULL DEFAULT NULL COMMENT '处理时间',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`review_id`) REFERENCES `reviews`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`appellant_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价申诉表';

-- ═══════════════════════════════════════════════════════════
-- 15. 信用分变动记录表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `credit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '用户ID',
    `change_amount` INT NOT NULL COMMENT '变动值(正加负减)',
    `score_before` INT NOT NULL COMMENT '变动前分数',
    `score_after` INT NOT NULL COMMENT '变动后分数',
    `reason` VARCHAR(500) NOT NULL COMMENT '变动原因',
    `related_task_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '关联委托ID',
    `operator_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '操作管理员ID(手动调整时)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='信用分变动记录表';

-- ═══════════════════════════════════════════════════════════
-- 16. 仲裁表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `arbitrations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `task_id` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT '委托ID',
    `initiator_id` BIGINT UNSIGNED NOT NULL COMMENT '发起人ID',
    `initiator_type` ENUM('client','helper') NOT NULL COMMENT '发起人角色',
    `reason` VARCHAR(1000) NOT NULL COMMENT '申请理由',
    `evidence` JSON DEFAULT NULL COMMENT '补充证据',
    -- 系统建议
    `system_suggestion_ratio` TINYINT DEFAULT NULL COMMENT '系统建议帮手比例 0-100',
    `system_suggestion_note` TEXT DEFAULT NULL COMMENT '系统建议说明',
    -- 管理员裁定
    `final_ratio` TINYINT DEFAULT NULL COMMENT '最终裁定帮手比例 0-100',
    `admin_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '裁定管理员ID',
    `admin_note` TEXT DEFAULT NULL COMMENT '裁定理由',
    -- 状态与时间
    `status` ENUM('pending_negotiation','system_suggested','pending_admin','resolved')
        DEFAULT 'pending_negotiation' COMMENT '状态',
    `suggested_at` TIMESTAMP NULL DEFAULT NULL COMMENT '系统建议生成时间',
    `resolved_at` TIMESTAMP NULL DEFAULT NULL COMMENT '裁定完成时间',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`initiator_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仲裁表';

-- ═══════════════════════════════════════════════════════════
-- 17. 通知表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '接收者ID',
    `type` VARCHAR(50) NOT NULL COMMENT '通知类型',
    `title` VARCHAR(200) NOT NULL COMMENT '通知标题',
    `content` TEXT DEFAULT NULL COMMENT '通知内容',
    `data` JSON DEFAULT NULL COMMENT '附加数据(关联ID等)',
    `is_read` TINYINT DEFAULT 0 COMMENT '是否已读',
    `read_at` TIMESTAMP NULL DEFAULT NULL COMMENT '阅读时间',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_read` (`user_id`, `is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='通知表';

-- ═══════════════════════════════════════════════════════════
-- 18. 通知偏好设置表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `notification_preferences` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT '用户ID',
    `task_notify` TINYINT DEFAULT 1 COMMENT '交易通知',
    `dispute_notify` TINYINT DEFAULT 1 COMMENT '仲裁通知(不可关闭)',
    `review_notify` TINYINT DEFAULT 1 COMMENT '评价通知',
    `system_notify` TINYINT DEFAULT 1 COMMENT '系统通知',
    `message_notify` TINYINT DEFAULT 1 COMMENT '私信通知',
    `quiet_start` TIME DEFAULT NULL COMMENT '免打扰开始时间',
    `quiet_end` TIME DEFAULT NULL COMMENT '免打扰结束时间',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='通知偏好设置表';

-- ═══════════════════════════════════════════════════════════
-- 19. 用户技能标签表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `user_skills` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '用户ID',
    `skill_name` VARCHAR(50) NOT NULL COMMENT '技能名称',
    `is_verified` TINYINT DEFAULT 0 COMMENT '是否已认证',
    `cert_image` VARCHAR(255) DEFAULT NULL COMMENT '认证材料图片',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_skill` (`skill_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户技能标签表';

-- ═══════════════════════════════════════════════════════════
-- 20. 用户关注表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `user_follows` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `follower_id` BIGINT UNSIGNED NOT NULL COMMENT '关注者ID',
    `followed_id` BIGINT UNSIGNED NOT NULL COMMENT '被关注者ID',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`follower_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`followed_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_follow` (`follower_id`, `followed_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户关注表';

-- ═══════════════════════════════════════════════════════════
-- 21. 用户黑名单表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `user_blacklists` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '拉黑者ID',
    `blocked_id` BIGINT UNSIGNED NOT NULL COMMENT '被拉黑者ID',
    `reason` VARCHAR(500) DEFAULT NULL COMMENT '拉黑原因',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`blocked_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_blacklist` (`user_id`, `blocked_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户黑名单表';

-- ═══════════════════════════════════════════════════════════
-- 22. 公告表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `announcements` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(200) NOT NULL COMMENT '公告标题',
    `content` TEXT NOT NULL COMMENT '公告内容',
    `category` ENUM('system','security','feature','other') DEFAULT 'system' COMMENT '公告分类',
    `is_pinned` TINYINT DEFAULT 0 COMMENT '是否置顶',
    `is_published` TINYINT DEFAULT 1 COMMENT '是否发布',
    `publish_at` TIMESTAMP NULL DEFAULT NULL COMMENT '定时发布时间',
    `audience` ENUM('all','client','helper') DEFAULT 'all' COMMENT '可见范围',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='公告表';

-- ═══════════════════════════════════════════════════════════
-- 23. 意见反馈表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `feedbacks` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '提交用户ID',
    `type` ENUM('suggestion','bug','experience','other') DEFAULT 'other' COMMENT '反馈类型',
    `content` TEXT NOT NULL COMMENT '反馈内容',
    `status` ENUM('pending','processing','resolved','closed') DEFAULT 'pending' COMMENT '处理状态',
    `admin_note` VARCHAR(500) DEFAULT NULL COMMENT '管理员回复',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='意见反馈表';

-- ═══════════════════════════════════════════════════════════
-- 24. 系统设置表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `system_settings` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE COMMENT '设置键名',
    `setting_value` TEXT DEFAULT NULL COMMENT '设置值',
    `description` VARCHAR(500) DEFAULT NULL COMMENT '说明',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统设置表';

-- ═══════════════════════════════════════════════════════════
-- 25. 管理员操作日志表
-- ═══════════════════════════════════════════════════════════
CREATE TABLE `admin_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `admin_id` BIGINT UNSIGNED NOT NULL COMMENT '管理员ID',
    `action` VARCHAR(100) NOT NULL COMMENT '操作类型',
    `target_type` VARCHAR(50) DEFAULT NULL COMMENT '操作对象类型',
    `target_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '操作对象ID',
    `content` TEXT DEFAULT NULL COMMENT '操作内容描述',
    `ip` VARCHAR(50) DEFAULT NULL COMMENT '操作IP',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_admin_time` (`admin_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员操作日志表';

-- ═══════════════════════════════════════════════════════════
-- 初始数据：委托分类
-- ═══════════════════════════════════════════════════════════
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`) VALUES
-- 一级分类
('跑腿代办', '🏃', NULL, 1),
('学习辅导', '📚', NULL, 2),
('技术服务', '💻', NULL, 3),
('二手交易', '🔄', NULL, 4),
('出行拼车', '🚗', NULL, 5),
('其他服务', '🎯', NULL, 6);

-- 二级分类（parent_id 需要根据实际插入的ID来设置，此处使用子查询处理）
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '代取快递', NULL, id, 1 FROM `task_categories` WHERE `name` = '跑腿代办' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '代买物品', NULL, id, 2 FROM `task_categories` WHERE `name` = '跑腿代办' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '代办事务', NULL, id, 3 FROM `task_categories` WHERE `name` = '跑腿代办' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '代排队', NULL, id, 4 FROM `task_categories` WHERE `name` = '跑腿代办' AND `parent_id` IS NULL;

INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '课程辅导', NULL, id, 1 FROM `task_categories` WHERE `name` = '学习辅导' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '考试冲刺', NULL, id, 2 FROM `task_categories` WHERE `name` = '学习辅导' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '技能教学', NULL, id, 3 FROM `task_categories` WHERE `name` = '学习辅导' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '作业讲解', NULL, id, 4 FROM `task_categories` WHERE `name` = '学习辅导' AND `parent_id` IS NULL;

INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '编程开发', NULL, id, 1 FROM `task_categories` WHERE `name` = '技术服务' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '设计美工', NULL, id, 2 FROM `task_categories` WHERE `name` = '技术服务' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '视频制作', NULL, id, 3 FROM `task_categories` WHERE `name` = '技术服务' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '电脑维修', NULL, id, 4 FROM `task_categories` WHERE `name` = '技术服务' AND `parent_id` IS NULL;

INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '教材教辅', NULL, id, 1 FROM `task_categories` WHERE `name` = '二手交易' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '电子产品', NULL, id, 2 FROM `task_categories` WHERE `name` = '二手交易' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '生活用品', NULL, id, 3 FROM `task_categories` WHERE `name` = '二手交易' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '其他闲置', NULL, id, 4 FROM `task_categories` WHERE `name` = '二手交易' AND `parent_id` IS NULL;

INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '市内拼车', NULL, id, 1 FROM `task_categories` WHERE `name` = '出行拼车' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '跨校出行', NULL, id, 2 FROM `task_categories` WHERE `name` = '出行拼车' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '接送服务', NULL, id, 3 FROM `task_categories` WHERE `name` = '出行拼车' AND `parent_id` IS NULL;

INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '活动协助', NULL, id, 1 FROM `task_categories` WHERE `name` = '其他服务' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '问卷调查', NULL, id, 2 FROM `task_categories` WHERE `name` = '其他服务' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '校园咨询', NULL, id, 3 FROM `task_categories` WHERE `name` = '其他服务' AND `parent_id` IS NULL;
INSERT INTO `task_categories` (`name`, `icon`, `parent_id`, `sort_order`)
SELECT '生活互助', NULL, id, 4 FROM `task_categories` WHERE `name` = '其他服务' AND `parent_id` IS NULL;

-- ═══════════════════════════════════════════════════════════
-- 初始数据：系统设置
-- ═══════════════════════════════════════════════════════════
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('commission_rate', '5', '平台佣金比例(%)'),
('default_credit_score', '60', '新用户默认信用分'),
('new_user_bonus', '50', '新用户注册赠送学友币'),
('task_expire_hours', '24', '委托超时自动取消小时数'),
('auto_confirm_hours', '24', '凭证提交后自动确认小时数'),
('arbitration_accept_hours', '12', '系统仲裁建议接受小时数'),
('review_auto_days', '7', '交易完成后自动评价天数'),
('draft_expire_days', '30', '草稿自动清理天数'),
('task_reward_min', '5', '委托酬金最低金额'),
('task_reward_max', '500', '委托酬金最高金额'),
('site_name', '学友帮', '网站名称'),
('site_description', '辽宁科技大学校园委托交易平台', '网站描述');

-- ═══════════════════════════════════════════════════════════
-- 初始数据：管理员账号 (密码: admin123)
-- ═══════════════════════════════════════════════════════════
INSERT INTO `users` (`student_id`, `nickname`, `email`, `password`, `is_admin`, `verification_level`, `credit_score`, `credit_level`) VALUES
('admin001', '系统管理员', 'admin@xueyoubang.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 2, 100, 'excellent');

-- 为管理员创建钱包
INSERT INTO `wallets` (`user_id`, `balance`) VALUES (1, 0);

-- ═══════════════════════════════════════════════════════════
-- 初始数据：测试公告
-- ═══════════════════════════════════════════════════════════
INSERT INTO `announcements` (`title`, `content`, `category`, `is_pinned`) VALUES
('欢迎使用学友帮！', '欢迎来到学友帮——校园委托交易平台。本平台旨在为辽宁科技大学的学生提供便捷的委托交易服务。请注意，本平台为课程项目演示，使用虚拟货币"学友币"，不涉及真实资金流转。', 'system', 1),
('安全交易提示', '为保障您的交易安全，请注意：\n1. 发布委托时准确描述需求；\n2. 接单前评估自身能力；\n3. 保留交易相关凭证；\n4. 遇到问题先通过私信沟通；\n5. 无法协商时可申请仲裁。', 'security', 0);

-- ═══════════════════════════════════════════════════════════
-- 完成
-- ═══════════════════════════════════════════════════════════
