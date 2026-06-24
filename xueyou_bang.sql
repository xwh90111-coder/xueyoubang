mysqldump: [Warning] Using a password on the command line interface can be insecure.
-- MySQL dump 10.13  Distrib 8.0.12, for Win64 (x86_64)
--
-- Host: localhost    Database: xueyou_bang
-- ------------------------------------------------------
-- Server version	8.0.12

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
 SET NAMES utf8mb4 ;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `xueyou_bang`
--

/*!40000 DROP DATABASE IF EXISTS `xueyou_bang`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `xueyou_bang` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `xueyou_bang`;

--
-- Table structure for table `admin_logs`
--

DROP TABLE IF EXISTS `admin_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `admin_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) unsigned NOT NULL COMMENT '管理员ID',
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '操作类型',
  `target_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '操作对象类型',
  `target_id` bigint(20) unsigned DEFAULT NULL COMMENT '操作对象ID',
  `content` text COLLATE utf8mb4_unicode_ci COMMENT '操作内容描述',
  `ip` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '操作IP',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_time` (`admin_id`,`created_at`),
  CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员操作日志表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_logs`
--

LOCK TABLES `admin_logs` WRITE;
/*!40000 ALTER TABLE `admin_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `admin_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `announcements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '公告标题',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '公告内容',
  `category` enum('system','security','feature','other') COLLATE utf8mb4_unicode_ci DEFAULT 'system' COMMENT '公告分类',
  `is_pinned` tinyint(4) DEFAULT '0' COMMENT '是否置顶',
  `is_published` tinyint(4) DEFAULT '1' COMMENT '是否发布',
  `publish_at` timestamp NULL DEFAULT NULL COMMENT '定时发布时间',
  `audience` enum('all','client','helper') COLLATE utf8mb4_unicode_ci DEFAULT 'all' COMMENT '可见范围',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='公告表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
INSERT INTO `announcements` VALUES (1,'欢迎使用学友帮！','欢迎来到学友帮——校园委托交易平台。本平台旨在为辽宁科技大学的学生提供便捷的委托交易服务。请注意，本平台为课程项目演示，使用虚拟货币\"学友币\"，不涉及真实资金流转。','system',1,1,NULL,'all','2026-06-22 02:33:53','2026-06-22 02:33:53'),(2,'安全交易提示','为保障您的交易安全，请注意：\n1. 发布委托时准确描述需求；\n2. 接单前评估自身能力；\n3. 保留交易相关凭证；\n4. 遇到问题先通过私信沟通；\n5. 无法协商时可申请仲裁。','security',0,1,NULL,'all','2026-06-22 02:33:53','2026-06-22 02:33:53');
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `arbitrations`
--

DROP TABLE IF EXISTS `arbitrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `arbitrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL COMMENT '委托ID',
  `initiator_id` bigint(20) unsigned NOT NULL COMMENT '发起人ID',
  `initiator_type` enum('client','helper') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '发起人角色',
  `reason` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '申请理由',
  `evidence` json DEFAULT NULL COMMENT '补充证据',
  `system_suggestion_ratio` tinyint(4) DEFAULT NULL COMMENT '系统建议帮手比例 0-100',
  `system_suggestion_note` text COLLATE utf8mb4_unicode_ci COMMENT '系统建议说明',
  `final_ratio` tinyint(4) DEFAULT NULL COMMENT '最终裁定帮手比例 0-100',
  `admin_id` bigint(20) unsigned DEFAULT NULL COMMENT '裁定管理员ID',
  `admin_note` text COLLATE utf8mb4_unicode_ci COMMENT '裁定理由',
  `status` enum('pending_negotiation','system_suggested','pending_admin','resolved') COLLATE utf8mb4_unicode_ci DEFAULT 'pending_negotiation' COMMENT '状态',
  `suggested_at` timestamp NULL DEFAULT NULL COMMENT '系统建议生成时间',
  `resolved_at` timestamp NULL DEFAULT NULL COMMENT '裁定完成时间',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `task_id` (`task_id`),
  KEY `initiator_id` (`initiator_id`),
  KEY `admin_id` (`admin_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `arbitrations_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `arbitrations_ibfk_2` FOREIGN KEY (`initiator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `arbitrations_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仲裁表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `arbitrations`
--

LOCK TABLES `arbitrations` WRITE;
/*!40000 ALTER TABLE `arbitrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `arbitrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `credit_logs`
--

DROP TABLE IF EXISTS `credit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `credit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
  `change_amount` int(11) NOT NULL COMMENT '变动值(正加负减)',
  `score_before` int(11) NOT NULL COMMENT '变动前分数',
  `score_after` int(11) NOT NULL COMMENT '变动后分数',
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '变动原因',
  `related_task_id` bigint(20) unsigned DEFAULT NULL COMMENT '关联委托ID',
  `operator_id` bigint(20) unsigned DEFAULT NULL COMMENT '操作管理员ID(手动调整时)',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`,`created_at`),
  CONSTRAINT `credit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='信用分变动记录表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `credit_logs`
--

LOCK TABLES `credit_logs` WRITE;
/*!40000 ALTER TABLE `credit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_verifications`
--

DROP TABLE IF EXISTS `email_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `email_verifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '邮箱地址',
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '验证码',
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '类型: register/reset_password/bind',
  `expires_at` timestamp NOT NULL COMMENT '过期时间',
  `is_used` tinyint(4) DEFAULT '0' COMMENT '是否已使用',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_type` (`email`,`type`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='邮箱验证码表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_verifications`
--

LOCK TABLES `email_verifications` WRITE;
/*!40000 ALTER TABLE `email_verifications` DISABLE KEYS */;
INSERT INTO `email_verifications` VALUES (1,'120233502001@ustl.edu.cn','775179','register','2026-06-22 07:51:14',0,'2026-06-22 07:41:14'),(2,'120233502001@ustl.edu.cn','918632','register','2026-06-22 07:52:15',0,'2026-06-22 07:42:15'),(3,'120233502001@ustl.edu.cn','619382','register','2026-06-22 07:54:45',0,'2026-06-22 07:44:45'),(4,'120233502001@ustl.edu.cn','551797','register','2026-06-22 07:57:54',0,'2026-06-22 07:47:54'),(5,'120233502001@ustl.edu.cn','748731','register','2026-06-22 08:00:21',0,'2026-06-22 07:50:21'),(6,'120233502001@ustl.edu.cn','372603','register','2026-06-22 08:05:42',0,'2026-06-22 07:55:42'),(7,'120@ustl.edu.cn','546290','register','2026-06-22 08:09:39',0,'2026-06-22 07:59:39'),(8,'120@ustl.edu.cn','086875','register','2026-06-22 08:10:47',0,'2026-06-22 08:00:47'),(9,'120233502002@ustl.edu.cn','681721','register','2026-06-23 00:44:10',1,'2026-06-23 00:34:10'),(10,'120233502002@ustl.edu.cn','624454','register','2026-06-23 00:52:50',1,'2026-06-23 00:42:50');
/*!40000 ALTER TABLE `email_verifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evidence_images`
--

DROP TABLE IF EXISTS `evidence_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `evidence_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evidence_id` bigint(20) unsigned NOT NULL COMMENT '凭证ID',
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '图片路径',
  `sort_order` int(11) DEFAULT '0' COMMENT '排序',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `evidence_id` (`evidence_id`),
  CONSTRAINT `evidence_images_ibfk_1` FOREIGN KEY (`evidence_id`) REFERENCES `task_evidences` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='凭证图片表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evidence_images`
--

LOCK TABLES `evidence_images` WRITE;
/*!40000 ALTER TABLE `evidence_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `evidence_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedbacks`
--

DROP TABLE IF EXISTS `feedbacks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `feedbacks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL COMMENT '提交用户ID',
  `type` enum('suggestion','bug','experience','other') COLLATE utf8mb4_unicode_ci DEFAULT 'other' COMMENT '反馈类型',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '反馈内容',
  `status` enum('pending','processing','resolved','closed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending' COMMENT '处理状态',
  `admin_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '管理员回复',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `feedbacks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='意见反馈表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedbacks`
--

LOCK TABLES `feedbacks` WRITE;
/*!40000 ALTER TABLE `feedbacks` DISABLE KEYS */;
/*!40000 ALTER TABLE `feedbacks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` bigint(20) unsigned NOT NULL COMMENT '发送者ID',
  `receiver_id` bigint(20) unsigned NOT NULL COMMENT '接收者ID',
  `task_id` bigint(20) unsigned DEFAULT NULL COMMENT '关联委托ID',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '消息内容',
  `message_type` enum('text','image','system') COLLATE utf8mb4_unicode_ci DEFAULT 'text' COMMENT '消息类型',
  `is_read` tinyint(4) DEFAULT '0' COMMENT '是否已读',
  `read_at` timestamp NULL DEFAULT NULL COMMENT '阅读时间',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_conversation` (`sender_id`,`receiver_id`),
  KEY `idx_task` (`task_id`),
  KEY `idx_receiver_read` (`receiver_id`,`is_read`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='私信表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_preferences`
--

DROP TABLE IF EXISTS `notification_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `notification_preferences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
  `task_notify` tinyint(4) DEFAULT '1' COMMENT '交易通知',
  `dispute_notify` tinyint(4) DEFAULT '1' COMMENT '仲裁通知(不可关闭)',
  `review_notify` tinyint(4) DEFAULT '1' COMMENT '评价通知',
  `system_notify` tinyint(4) DEFAULT '1' COMMENT '系统通知',
  `message_notify` tinyint(4) DEFAULT '1' COMMENT '私信通知',
  `quiet_start` time DEFAULT NULL COMMENT '免打扰开始时间',
  `quiet_end` time DEFAULT NULL COMMENT '免打扰结束时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `notification_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='通知偏好设置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_preferences`
--

LOCK TABLES `notification_preferences` WRITE;
/*!40000 ALTER TABLE `notification_preferences` DISABLE KEYS */;
INSERT INTO `notification_preferences` VALUES (1,2,1,1,1,1,1,NULL,NULL),(2,3,1,1,1,1,1,NULL,NULL),(3,4,1,1,1,1,1,NULL,NULL);
/*!40000 ALTER TABLE `notification_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '接收者ID',
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '通知类型',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '通知标题',
  `content` text COLLATE utf8mb4_unicode_ci COMMENT '通知内容',
  `data` json DEFAULT NULL COMMENT '附加数据(关联ID等)',
  `is_read` tinyint(4) DEFAULT '0' COMMENT '是否已读',
  `read_at` timestamp NULL DEFAULT NULL COMMENT '阅读时间',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_read` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='通知表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `review_appeals`
--

DROP TABLE IF EXISTS `review_appeals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `review_appeals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) unsigned NOT NULL COMMENT '评价ID',
  `appellant_id` bigint(20) unsigned NOT NULL COMMENT '申诉人ID',
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '申诉理由',
  `evidence` json DEFAULT NULL COMMENT '证据图片路径',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'pending' COMMENT '状态',
  `admin_id` bigint(20) unsigned DEFAULT NULL COMMENT '处理管理员ID',
  `admin_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '处理备注',
  `processed_at` timestamp NULL DEFAULT NULL COMMENT '处理时间',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `review_id` (`review_id`),
  KEY `appellant_id` (`appellant_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `review_appeals_ibfk_1` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE,
  CONSTRAINT `review_appeals_ibfk_2` FOREIGN KEY (`appellant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `review_appeals_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价申诉表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `review_appeals`
--

LOCK TABLES `review_appeals` WRITE;
/*!40000 ALTER TABLE `review_appeals` DISABLE KEYS */;
/*!40000 ALTER TABLE `review_appeals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL COMMENT '委托ID',
  `reviewer_id` bigint(20) unsigned NOT NULL COMMENT '评价者ID',
  `reviewee_id` bigint(20) unsigned NOT NULL COMMENT '被评价者ID',
  `quality_rating` tinyint(4) DEFAULT NULL COMMENT '完成质量 1-5',
  `attitude_rating` tinyint(4) DEFAULT NULL COMMENT '沟通态度 1-5',
  `punctuality_rating` tinyint(4) DEFAULT NULL COMMENT '守时程度 1-5',
  `accuracy_rating` tinyint(4) DEFAULT NULL COMMENT '描述准确 1-5',
  `payment_rating` tinyint(4) DEFAULT NULL COMMENT '付款及时 1-5',
  `overall_rating` tinyint(4) NOT NULL COMMENT '总体评分 1-5',
  `content` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '文字评价',
  `is_anonymous` tinyint(4) DEFAULT '1' COMMENT '是否匿名展示',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_review` (`task_id`,`reviewer_id`,`reviewee_id`),
  KEY `reviewer_id` (`reviewer_id`),
  KEY `idx_reviewee` (`reviewee_id`),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`reviewee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评价表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `system_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '设置键名',
  `setting_value` text COLLATE utf8mb4_unicode_ci COMMENT '设置值',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '说明',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统设置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'commission_rate','5','平台佣金比例(%)','2026-06-22 02:33:53'),(2,'default_credit_score','60','新用户默认信用分','2026-06-22 02:33:53'),(3,'new_user_bonus','50','新用户注册赠送学友币','2026-06-22 02:33:53'),(4,'task_expire_hours','24','委托超时自动取消小时数','2026-06-22 02:33:53'),(5,'auto_confirm_hours','24','凭证提交后自动确认小时数','2026-06-22 02:33:53'),(6,'arbitration_accept_hours','12','系统仲裁建议接受小时数','2026-06-22 02:33:53'),(7,'review_auto_days','7','交易完成后自动评价天数','2026-06-22 02:33:53'),(8,'draft_expire_days','30','草稿自动清理天数','2026-06-22 02:33:53'),(9,'task_reward_min','5','委托酬金最低金额','2026-06-22 02:33:53'),(10,'task_reward_max','500','委托酬金最高金额','2026-06-22 02:33:53'),(11,'site_name','学友帮','网站名称','2026-06-22 02:33:53'),(12,'site_description','辽宁科技大学校园委托交易平台','网站描述','2026-06-22 02:33:53');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_applications`
--

DROP TABLE IF EXISTS `task_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `task_applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL COMMENT '委托ID',
  `helper_id` bigint(20) unsigned NOT NULL COMMENT '申请者ID',
  `reason` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '申请理由',
  `status` enum('pending','accepted','rejected','expired') COLLATE utf8mb4_unicode_ci DEFAULT 'pending' COMMENT '状态',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_apply` (`task_id`,`helper_id`),
  KEY `helper_id` (`helper_id`),
  CONSTRAINT `task_applications_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_applications_ibfk_2` FOREIGN KEY (`helper_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='接单申请表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_applications`
--

LOCK TABLES `task_applications` WRITE;
/*!40000 ALTER TABLE `task_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_categories`
--

DROP TABLE IF EXISTS `task_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `task_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分类名称',
  `icon` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '图标',
  `parent_id` bigint(20) unsigned DEFAULT NULL COMMENT '父分类ID(二级分类)',
  `sort_order` int(11) DEFAULT '0' COMMENT '排序',
  `is_active` tinyint(4) DEFAULT '1' COMMENT '是否启用',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_parent` (`parent_id`),
  CONSTRAINT `task_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `task_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托分类表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_categories`
--

LOCK TABLES `task_categories` WRITE;
/*!40000 ALTER TABLE `task_categories` DISABLE KEYS */;
INSERT INTO `task_categories` VALUES (1,'跑腿代办','🏃',NULL,1,1,'2026-06-22 02:33:53'),(2,'学习辅导','📚',NULL,2,1,'2026-06-22 02:33:53'),(3,'技术服务','💻',NULL,3,1,'2026-06-22 02:33:53'),(4,'二手交易','🔄',NULL,4,1,'2026-06-22 02:33:53'),(5,'出行拼车','🚗',NULL,5,1,'2026-06-22 02:33:53'),(6,'其他服务','🎯',NULL,6,1,'2026-06-22 02:33:53'),(7,'代取快递',NULL,1,1,1,'2026-06-22 02:33:53'),(8,'代买物品',NULL,1,2,1,'2026-06-22 02:33:53'),(9,'代办事务',NULL,1,3,1,'2026-06-22 02:33:53'),(10,'代排队',NULL,1,4,1,'2026-06-22 02:33:53'),(11,'课程辅导',NULL,2,1,1,'2026-06-22 02:33:53'),(12,'考试冲刺',NULL,2,2,1,'2026-06-22 02:33:53'),(13,'技能教学',NULL,2,3,1,'2026-06-22 02:33:53'),(14,'作业讲解',NULL,2,4,1,'2026-06-22 02:33:53'),(15,'编程开发',NULL,3,1,1,'2026-06-22 02:33:53'),(16,'设计美工',NULL,3,2,1,'2026-06-22 02:33:53'),(17,'视频制作',NULL,3,3,1,'2026-06-22 02:33:53'),(18,'电脑维修',NULL,3,4,1,'2026-06-22 02:33:53'),(19,'教材教辅',NULL,4,1,1,'2026-06-22 02:33:53'),(20,'电子产品',NULL,4,2,1,'2026-06-22 02:33:53'),(21,'生活用品',NULL,4,3,1,'2026-06-22 02:33:53'),(22,'其他闲置',NULL,4,4,1,'2026-06-22 02:33:53'),(23,'市内拼车',NULL,5,1,1,'2026-06-22 02:33:53'),(24,'跨校出行',NULL,5,2,1,'2026-06-22 02:33:53'),(25,'接送服务',NULL,5,3,1,'2026-06-22 02:33:53'),(26,'活动协助',NULL,6,1,1,'2026-06-22 02:33:53'),(27,'问卷调查',NULL,6,2,1,'2026-06-22 02:33:53'),(28,'校园咨询',NULL,6,3,1,'2026-06-22 02:33:53'),(29,'生活互助',NULL,6,4,1,'2026-06-22 02:33:53');
/*!40000 ALTER TABLE `task_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_evidences`
--

DROP TABLE IF EXISTS `task_evidences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `task_evidences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL COMMENT '委托ID',
  `helper_id` bigint(20) unsigned NOT NULL COMMENT '提交者ID',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '完成说明',
  `submitted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '提交时间',
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `helper_id` (`helper_id`),
  CONSTRAINT `task_evidences_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_evidences_ibfk_2` FOREIGN KEY (`helper_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='完成凭证表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_evidences`
--

LOCK TABLES `task_evidences` WRITE;
/*!40000 ALTER TABLE `task_evidences` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_evidences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_images`
--

DROP TABLE IF EXISTS `task_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `task_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` bigint(20) unsigned NOT NULL COMMENT '委托ID',
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '图片路径',
  `sort_order` int(11) DEFAULT '0' COMMENT '排序',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  CONSTRAINT `task_images_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托图片表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_images`
--

LOCK TABLES `task_images` WRITE;
/*!40000 ALTER TABLE `task_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_templates`
--

DROP TABLE IF EXISTS `task_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `task_templates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '模板名称',
  `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '委托标题',
  `category_id` bigint(20) unsigned DEFAULT NULL COMMENT '分类ID',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT '描述',
  `reward` int(10) unsigned DEFAULT NULL COMMENT '酬金',
  `accept_mode` enum('instant','apply') COLLATE utf8mb4_unicode_ci DEFAULT 'instant' COMMENT '接单模式',
  `required_skills` json DEFAULT NULL COMMENT '要求技能',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `task_templates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托模板表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_templates`
--

LOCK TABLES `task_templates` WRITE;
/*!40000 ALTER TABLE `task_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `task_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '委托人ID',
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '委托标题',
  `category_id` bigint(20) unsigned NOT NULL COMMENT '分类ID(二级)',
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '详细描述',
  `reward` int(10) unsigned NOT NULL COMMENT '酬金(学友币)',
  `deadline` timestamp NOT NULL COMMENT '截止时间',
  `accept_mode` enum('instant','apply') COLLATE utf8mb4_unicode_ci DEFAULT 'instant' COMMENT '接单模式',
  `required_skills` json DEFAULT NULL COMMENT '要求技能标签',
  `status` enum('draft','pending','in_progress','submitted','completed','cancelled','dispute','expired','auto_confirmed') COLLATE utf8mb4_unicode_ci DEFAULT 'draft' COMMENT '委托状态',
  `helper_id` bigint(20) unsigned DEFAULT NULL COMMENT '帮手ID',
  `accepted_at` timestamp NULL DEFAULT NULL COMMENT '接单时间',
  `submitted_at` timestamp NULL DEFAULT NULL COMMENT '凭证提交时间',
  `completed_at` timestamp NULL DEFAULT NULL COMMENT '完成时间',
  `cancelled_at` timestamp NULL DEFAULT NULL COMMENT '取消时间',
  `cancel_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '取消原因',
  `cancel_by` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '取消操作者 client/helper/system',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_category` (`category_id`),
  KEY `idx_deadline` (`deadline`),
  KEY `idx_user_status` (`user_id`,`status`),
  KEY `idx_helper_status` (`helper_id`,`status`),
  FULLTEXT KEY `ft_search` (`title`,`description`),
  CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `task_categories` (`id`),
  CONSTRAINT `tasks_ibfk_3` FOREIGN KEY (`helper_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='委托表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tasks`
--

LOCK TABLES `tasks` WRITE;
/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES (1,3,'帮取快递',7,'今天快递站关门之前取了送到我宿舍，取件码私聊',5,'2026-06-22 14:04:00','instant','[\"gaoshu\"]','pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-06-22 08:37:49','2026-06-22 08:37:49');
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
  `task_id` bigint(20) unsigned DEFAULT NULL COMMENT '关联委托ID',
  `type` enum('freeze','unfreeze','payment','refund','commission','bonus','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '交易类型',
  `amount` int(11) NOT NULL COMMENT '金额(正收入负支出)',
  `balance_before` int(11) NOT NULL COMMENT '交易前余额',
  `balance_after` int(11) NOT NULL COMMENT '交易后余额',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '交易说明',
  `operator_id` bigint(20) unsigned DEFAULT NULL COMMENT '操作者ID(管理员调整时)',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_time` (`user_id`,`created_at`),
  KEY `idx_type` (`type`),
  KEY `idx_task` (`task_id`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='交易记录表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,2,NULL,'bonus',50,0,50,'新用户注册赠送学友币',NULL,'2026-06-22 07:57:27'),(2,3,NULL,'bonus',50,0,50,'新用户注册赠送学友币',NULL,'2026-06-22 08:03:12'),(3,3,NULL,'freeze',-5,50,45,'发布委托冻结酬金',NULL,'2026-06-22 08:37:49'),(4,4,NULL,'bonus',50,0,50,'新用户注册赠送学友币',NULL,'2026-06-23 00:43:06');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_blacklists`
--

DROP TABLE IF EXISTS `user_blacklists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `user_blacklists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '拉黑者ID',
  `blocked_id` bigint(20) unsigned NOT NULL COMMENT '被拉黑者ID',
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '拉黑原因',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_blacklist` (`user_id`,`blocked_id`),
  KEY `blocked_id` (`blocked_id`),
  CONSTRAINT `user_blacklists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_blacklists_ibfk_2` FOREIGN KEY (`blocked_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户黑名单表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_blacklists`
--

LOCK TABLES `user_blacklists` WRITE;
/*!40000 ALTER TABLE `user_blacklists` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_blacklists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_follows`
--

DROP TABLE IF EXISTS `user_follows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `user_follows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `follower_id` bigint(20) unsigned NOT NULL COMMENT '关注者ID',
  `followed_id` bigint(20) unsigned NOT NULL COMMENT '被关注者ID',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_follow` (`follower_id`,`followed_id`),
  KEY `followed_id` (`followed_id`),
  CONSTRAINT `user_follows_ibfk_1` FOREIGN KEY (`follower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_follows_ibfk_2` FOREIGN KEY (`followed_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户关注表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_follows`
--

LOCK TABLES `user_follows` WRITE;
/*!40000 ALTER TABLE `user_follows` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_follows` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_skills`
--

DROP TABLE IF EXISTS `user_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `user_skills` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
  `skill_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '技能名称',
  `is_verified` tinyint(4) DEFAULT '0' COMMENT '是否已认证',
  `cert_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '认证材料图片',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_skill` (`skill_name`),
  CONSTRAINT `user_skills_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户技能标签表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_skills`
--

LOCK TABLES `user_skills` WRITE;
/*!40000 ALTER TABLE `user_skills` DISABLE KEYS */;
INSERT INTO `user_skills` VALUES (1,3,'高等数学',0,NULL,'2026-06-22 08:20:49');
/*!40000 ALTER TABLE `user_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nickname` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '昵称',
  `email` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手机号',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '密码(bcrypt加密)',
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '头像路径',
  `gender` tinyint(4) DEFAULT '0' COMMENT '性别 0未知 1男 2女',
  `department` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '院系',
  `grade` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '年级',
  `bio` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '个人简介',
  `verification_level` tinyint(4) DEFAULT '0' COMMENT '身份验证 0未验证 1基础验证 2实名认证 3优质用户',
  `student_card_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '学生证照片',
  `credit_score` int(11) DEFAULT '60' COMMENT '信用分 0-100',
  `credit_level` enum('excellent','good','normal','poor') COLLATE utf8mb4_unicode_ci DEFAULT 'normal' COMMENT '信用等级',
  `is_banned` tinyint(4) DEFAULT '0' COMMENT '是否封禁',
  `banned_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '封禁原因',
  `banned_until` timestamp NULL DEFAULT NULL COMMENT '封禁截止时间',
  `is_admin` tinyint(4) DEFAULT '0' COMMENT '是否管理员',
  `last_login_at` timestamp NULL DEFAULT NULL COMMENT '最后登录时间',
  `last_login_ip` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '最后登录IP',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`),
  KEY `idx_email` (`email`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_credit_score` (`credit_score`),
  KEY `idx_verification` (`verification_level`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin001','系统管理员','admin@xueyoubang.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,0,NULL,NULL,NULL,2,NULL,100,'excellent',0,NULL,NULL,1,NULL,NULL,'2026-06-22 02:33:53','2026-06-22 02:33:53'),(2,'t120233502001','miao','120@ustl.edu.cn',NULL,'$2y$10$JXdpHFwlSGjAn2a2kORwpuxNFXyBbH1z6vJEgxIQLA2m07MhJTweW',NULL,0,NULL,NULL,NULL,0,NULL,60,'normal',0,NULL,NULL,0,NULL,NULL,'2026-06-22 07:57:27','2026-06-22 07:57:27'),(3,'t1202335','miao','12110@ustl.edu.cn',NULL,'$2y$10$izMMUFBnOf2lKJKg7yGlBOpGRmLRLEVG4Gb9zMmn5Kb6ekGz4c6YS','/assets/uploads/avatars/avatar_3_1782116432.png',0,NULL,NULL,NULL,1,'/assets/uploads/certifications/student_card_3_1782117525.png',60,'normal',0,NULL,NULL,0,NULL,NULL,'2026-06-22 08:03:12','2026-06-22 08:38:45'),(4,'120233502002','mi','120233502002@ustl.edu.cn',NULL,'$2y$10$m/gRwma.oIL2F/.6ox987.MPG7DmihH1YxULPrM0Cnp1rnr8M7WYq',NULL,0,NULL,NULL,NULL,0,NULL,60,'normal',0,NULL,NULL,0,NULL,NULL,'2026-06-23 00:43:06','2026-06-23 00:43:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wallets`
--

DROP TABLE IF EXISTS `wallets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
 SET character_set_client = utf8mb4 ;
CREATE TABLE `wallets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL COMMENT '用户ID',
  `balance` int(10) unsigned DEFAULT '0' COMMENT '可用余额(学友币)',
  `frozen_balance` int(10) unsigned DEFAULT '0' COMMENT '冻结金额(学友币)',
  `total_income` int(10) unsigned DEFAULT '0' COMMENT '累计收入',
  `total_expense` int(10) unsigned DEFAULT '0' COMMENT '累计支出',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `wallets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户钱包表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallets`
--

LOCK TABLES `wallets` WRITE;
/*!40000 ALTER TABLE `wallets` DISABLE KEYS */;
INSERT INTO `wallets` VALUES (1,1,0,0,0,0,'2026-06-22 02:33:53','2026-06-22 02:33:53'),(2,2,50,0,0,0,'2026-06-22 07:57:27','2026-06-22 07:57:27'),(3,3,45,5,0,0,'2026-06-22 08:03:12','2026-06-22 08:37:49'),(4,4,50,0,0,0,'2026-06-23 00:43:06','2026-06-23 00:43:06');
/*!40000 ALTER TABLE `wallets` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-23 10:25:40
