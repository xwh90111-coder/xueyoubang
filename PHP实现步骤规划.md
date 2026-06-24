# 学友帮——校园委托交易平台 PHP实现步骤规划

---

> **技术栈**：PHP 8.x + MySQL 8.0 + Laravel 10.x（或ThinkPHP 8.x）+ Redis + WebSocket
> **开发模式**：前后端不分离（服务端渲染 + AJAX），或前后端分离（RESTful API + Vue.js）
> **文档日期**：2026年6月22日

---

## 总体阶段划分

```
第一阶段：项目初始化与环境搭建          （预计2-3天）
第二阶段：用户系统                      （预计3-5天）
第三阶段：委托发布与管理                （预计4-6天）
第四阶段：任务大厅与接单系统            （预计4-6天）
第五阶段：任务执行与凭证提交            （预计3-4天）
第六阶段：资金系统                      （预计3-5天）
第七阶段：私信沟通系统                  （预计3-4天）
第八阶段：评价与信用体系                （预计3-4天）
第九阶段：仲裁系统                      （预计4-6天）
第十阶段：消息通知系统                  （预计3-4天）
第十一阶段：后台管理系统                （预计5-7天）
第十二阶段：辅助功能 + 优化 + 测试      （预计4-6天）
第十三阶段：部署上线                    （预计1-2天）

总预计工作量：约 45-60 天（1人全职），团队协作可并行压缩至 20-30 天
```

---

## 第一阶段：项目初始化与环境搭建

### 步骤1.1：环境准备

| 任务 | 详细说明 |
|------|----------|
| 安装PHP 8.x | 安装PHP 8.1或8.2，配置php.ini（开启必要的扩展：pdo_mysql、mbstring、gd、curl、fileinfo、openssl） |
| 安装MySQL 8.0 | 创建数据库 `xueyou_bang`，设置字符集 utf8mb4 |
| 安装Redis | 用于Session存储、缓存和消息队列 |
| 安装Composer | PHP包管理工具，用于安装框架和第三方库 |
| 安装Node.js + npm | 用于前端资源编译（Laravel Mix / Vite） |

### 步骤1.2：框架初始化

| 任务 | 详细说明 |
|------|----------|
| 创建Laravel项目 | `composer create-project laravel/laravel xueyou_bang` |
| 配置.env文件 | 配置数据库连接、Redis连接、邮件服务、APP_URL等 |
| 设置基础目录权限 | `storage/` 和 `bootstrap/cache/` 目录设置可写权限 |
| 配置Git仓库 | 初始化Git，创建 `.gitignore`，首次提交 |

### 步骤1.3：项目基础配置

| 任务 | 详细说明 |
|------|----------|
| 配置数据库连接 | `.env`中设置 MySQL 连接参数 |
| 配置Redis连接 | `.env`中设置 Redis 连接参数 |
| 配置时区和语言 | 设置中国时区 `Asia/Shanghai`，中文语言包 |
| 配置Session驱动 | 使用 Redis 作为 Session 驱动 |
| 配置日志 | 设置按日切割日志 |
| 安装Laravel Debugbar | 开发环境调试工具 |

### 步骤1.4：基础目录结构规划

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Web/          # 前台控制器
│   │   │   ├── Auth/     # 登录注册
│   │   │   ├── Task/     # 委托相关
│   │   │   ├── Order/    # 订单相关
│   │   │   ├── Message/  # 私信
│   │   │   ├── Wallet/   # 资金
│   │   │   ├── Review/   # 评价
│   │   │   └── User/     # 用户中心
│   │   └── Admin/        # 后台控制器
│   ├── Middleware/       # 中间件（鉴权、角色等）
│   └── Requests/         # 表单验证请求类
├── Models/               # Eloquent 模型
├── Services/             # 业务逻辑层
├── Events/               # 事件类
├── Listeners/            # 监听器
├── Notifications/        # 通知类
├── Enums/                # 枚举类（委托状态、用户等级等）
├── Helpers/              # 辅助函数
└── Jobs/                 # 队列任务
```

### 步骤1.5：前端基础搭建

| 任务 | 详细说明 |
|------|----------|
| 安装前端依赖 | Bootstrap 5 + 自定义CSS变量 |
| 创建基础布局 | 主布局模板（头部导航、侧边栏、内容区、底部） |
| 响应式断点 | PC（≥1024px）、平板（768-1023px）、手机（<768px） |
| 公共组件开发 | 导航栏、页脚、分页、面包屑、加载动画、空状态提示、错误提示 |

---

## 第二阶段：用户系统

### 步骤2.1：数据库迁移——用户相关表

```sql
-- 用户表
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE COMMENT '学号',
    nickname VARCHAR(50) NOT NULL COMMENT '昵称',
    email VARCHAR(100) UNIQUE COMMENT '邮箱',
    phone VARCHAR(20) UNIQUE COMMENT '手机号',
    password VARCHAR(255) NOT NULL COMMENT '密码(bcrypt)',
    avatar VARCHAR(255) DEFAULT NULL COMMENT '头像路径',
    gender TINYINT DEFAULT 0 COMMENT '性别 0未知 1男 2女',
    department VARCHAR(100) DEFAULT NULL COMMENT '院系',
    grade VARCHAR(20) DEFAULT NULL COMMENT '年级',
    bio VARCHAR(500) DEFAULT NULL COMMENT '个人简介',
    verification_level TINYINT DEFAULT 0 COMMENT '身份验证等级 0未验证 1基础验证 2实名认证',
    student_card_image VARCHAR(255) DEFAULT NULL COMMENT '学生证照片路径',
    credit_score INT DEFAULT 60 COMMENT '信用分 0-100',
    credit_level ENUM('excellent','good','normal','poor') DEFAULT 'normal' COMMENT '信用等级',
    is_banned TINYINT DEFAULT 0 COMMENT '是否被封禁',
    banned_reason VARCHAR(500) DEFAULT NULL COMMENT '封禁原因',
    banned_until TIMESTAMP NULL DEFAULT NULL COMMENT '封禁截止时间',
    last_login_at TIMESTAMP NULL DEFAULT NULL COMMENT '最后登录时间',
    last_login_ip VARCHAR(50) DEFAULT NULL COMMENT '最后登录IP',
    remember_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 邮箱验证码表
CREATE TABLE email_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    code VARCHAR(10) NOT NULL,
    type VARCHAR(30) NOT NULL COMMENT '验证类型 register/reset_password/bind',
    expires_at TIMESTAMP NOT NULL,
    is_used TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 用户技能标签表
CREATE TABLE user_skills (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    skill_name VARCHAR(50) NOT NULL,
    is_verified TINYINT DEFAULT 0 COMMENT '是否已认证',
    cert_image VARCHAR(255) DEFAULT NULL COMMENT '认证材料图片',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 用户收藏/关注表
CREATE TABLE user_follows (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    follower_id BIGINT UNSIGNED NOT NULL COMMENT '关注者ID',
    followed_id BIGINT UNSIGNED NOT NULL COMMENT '被关注者ID',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (followed_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_follow (follower_id, followed_id)
);

-- 用户黑名单表
CREATE TABLE user_blacklists (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL COMMENT '拉黑者ID',
    blocked_id BIGINT UNSIGNED NOT NULL COMMENT '被拉黑者ID',
    reason VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (blocked_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_blacklist (user_id, blocked_id)
);
```

### 步骤2.2：用户注册

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.2.1 | 创建注册页面 | 表单字段：昵称、学号、邮箱/手机号、密码、确认密码 |
| 2.2.2 | 客户端表单验证 | 学号格式校验、密码长度8-20且含字母数字、两次密码一致 |
| 2.2.3 | 服务端验证 | 创建 `RegisterRequest` 表单验证类，学号/邮箱/手机唯一性校验 |
| 2.2.4 | 邮箱验证码发送 | 生成6位验证码，存入 `email_verifications` 表，10分钟有效期，调用邮件发送 |
| 2.2.5 | 验证码校验 | 校验验证码正确性和有效期 |
| 2.2.6 | 创建用户 | 密码使用 `bcrypt()` 加密，初始信用分60，身份等级0（未验证） |
| 2.2.7 | 注册成功 | 自动登录，跳转到首页，展示引导提示 |

### 步骤2.3：用户登录

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.3.1 | 创建登录页面 | 支持学号/邮箱/手机号 + 密码登录，记住我功能 |
| 2.3.2 | 登录逻辑 | 使用 Laravel Auth Session，校验账号密码和封禁状态 |
| 2.3.3 | 登录限制 | 同一IP连续5次失败锁定15分钟（Redis计数器） |
| 2.3.4 | 记住我 | 7天有效期 |
| 2.3.5 | 登录日志 | 记录最后登录时间和IP |

### 步骤2.4：密码相关

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.4.1 | 忘记密码 | 通过邮箱验证码重置密码 |
| 2.4.2 | 修改密码 | 登录后修改密码（需验证原密码或邮箱验证码） |

### 步骤2.5：校园身份验证

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.5.1 | 基础验证 | 验证校园邮箱（发送验证码到 @xxx.edu.cn 邮箱），验证后身份等级→1 |
| 2.5.2 | 实名认证 | 上传学生证照片，填写补充信息，提交管理员审核 |
| 2.5.3 | 认证状态展示 | 个人中心展示当前身份等级和对应权限说明 |

### 步骤2.6：个人信息管理

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.6.1 | 个人资料页 | 展示和编辑昵称、头像、性别、院系、年级、个人简介 |
| 2.6.2 | 头像上传 | 裁剪上传（支持JPG/PNG，限制2MB，自动压缩缩略图） |
| 2.6.3 | 联系方式管理 | 绑定/修改手机号、邮箱 |
| 2.6.4 | 用户主页 | 公开展示昵称、头像、信用分、信用等级、历史评价 |

### 步骤2.7：角色切换

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.7.1 | 角色切换入口 | 顶部导航栏一键切换委托人/帮手模式 |
| 2.7.2 | 界面变化 | 切换后导航菜单、首页内容按角色显示不同内容 |
| 2.7.3 | 状态保持 | 切换状态通过Session保持 |

### 步骤2.8：中间件和权限

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 2.8.1 | 登录中间件 | `auth` 中间件，未登录跳转登录页 |
| 2.8.2 | 角色中间件 | 检查用户可执行的操作是否在角色权限内 |
| 2.8.3 | 封禁中间件 | 检查用户是否被封禁，封禁用户强制退出 |
| 2.8.4 | 认证中间件 | 未基础验证的用户限制发布/接单功能 |

---

## 第三阶段：委托发布与管理

### 步骤3.1：数据库迁移——委托相关表

```sql
-- 委托分类表
CREATE TABLE task_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL COMMENT '分类名称',
    icon VARCHAR(30) DEFAULT NULL COMMENT '图标',
    parent_id BIGINT UNSIGNED DEFAULT NULL COMMENT '父分类ID(二级分类)',
    sort_order INT DEFAULT 0 COMMENT '排序',
    is_active TINYINT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES task_categories(id) ON DELETE SET NULL
);

-- 委托表
CREATE TABLE tasks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL COMMENT '委托人ID',
    title VARCHAR(100) NOT NULL COMMENT '标题',
    category_id BIGINT UNSIGNED NOT NULL COMMENT '分类ID(二级)',
    description TEXT NOT NULL COMMENT '详细描述',
    reward INT UNSIGNED NOT NULL COMMENT '酬金(学友币)',
    deadline TIMESTAMP NOT NULL COMMENT '截止时间',
    accept_mode ENUM('instant','apply') DEFAULT 'instant' COMMENT '接单模式 instant直接抢单 apply申请接单',
    required_skills JSON DEFAULT NULL COMMENT '要求技能标签',
    status ENUM('draft','pending','in_progress','submitted','completed','cancelled','dispute','expired','auto_confirmed')
        DEFAULT 'draft' COMMENT '委托状态',
    helper_id BIGINT UNSIGNED DEFAULT NULL COMMENT '帮手ID',
    accepted_at TIMESTAMP NULL DEFAULT NULL COMMENT '接单时间',
    submitted_at TIMESTAMP NULL DEFAULT NULL COMMENT '凭证提交时间',
    completed_at TIMESTAMP NULL DEFAULT NULL COMMENT '完成时间',
    cancelled_at TIMESTAMP NULL DEFAULT NULL COMMENT '取消时间',
    cancel_reason VARCHAR(500) DEFAULT NULL COMMENT '取消原因',
    cancel_by VARCHAR(20) DEFAULT NULL COMMENT '取消操作者 client/helper/system',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES task_categories(id),
    FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_category (category_id),
    INDEX idx_deadline (deadline),
    FULLTEXT INDEX ft_search (title, description)
);

-- 委托图片表
CREATE TABLE task_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

-- 委托草稿表（也可以直接用tasks表的draft状态）
-- 如果tasks表已经用draft状态，此表可省略

-- 委托模板表
CREATE TABLE task_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL COMMENT '模板名称',
    title VARCHAR(100) DEFAULT NULL,
    category_id BIGINT UNSIGNED DEFAULT NULL,
    description TEXT DEFAULT NULL,
    reward INT UNSIGNED DEFAULT NULL,
    accept_mode ENUM('instant','apply') DEFAULT 'instant',
    required_skills JSON DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 接单申请表（申请接单模式）
CREATE TABLE task_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    helper_id BIGINT UNSIGNED NOT NULL COMMENT '申请者ID',
    reason VARCHAR(200) NOT NULL COMMENT '申请理由',
    status ENUM('pending','accepted','rejected','expired') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_apply (task_id, helper_id)
);
```

### 步骤3.2：委托分类初始化

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 3.2.1 | 创建Seeder | 编写 `TaskCategorySeeder`，插入预设的6个一级分类和对应的二级分类 |
| 3.2.2 | 运行迁移和填充 | `php artisan migrate --seed` |

### 步骤3.3：发布委托功能

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 3.3.1 | 创建发布页面 | 表单字段：标题、分类（级联选择）、详细描述（富文本编辑器）、酬金、截止时间（日期选择器）、要求技能（标签输入）、图片上传、接单模式 |
| 3.3.2 | 富文本编辑器 | 集成轻量级富文本编辑器（如TinyMCE或Summernote） |
| 3.3.3 | 图片上传 | 实现拖拽/点击上传，前端压缩预览，限制5张、单张5MB、JPG/PNG/GIF |
| 3.3.4 | 服务端验证 | 创建 `StoreTaskRequest`：标题5-50字、酬金5-500、截止时间必须晚于当前时间 |
| 3.3.5 | 发布限制校验 | 检查：①当前进行中委托数是否达上限；②冻结酬金总额是否达上限；③余额是否足够；④内容是否含违禁词 |
| 3.3.6 | 创建委托 | 事务操作：扣减用户余额（冻结）→ 创建委托记录 → 创建交易流水记录 |
| 3.3.7 | 发布后跳转 | 跳转到委托详情页，展示"发布成功"提示 |

### 步骤3.4：草稿功能

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 3.4.1 | 自动保存 | 前端每30秒自动保存草稿（AJAX请求），status='draft' |
| 3.4.2 | 草稿列表 | "我的委托"中展示草稿列表 |
| 3.4.3 | 继续编辑 | 点击草稿恢复表单，可继续编辑并正式发布 |
| 3.4.4 | 草稿清理 | 定时任务：每天清理超过30天的草稿 |

### 步骤3.5：委托模板功能

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 3.5.1 | 保存模板 | 发布成功后可选"保存为模板"，存储到 `task_templates` 表 |
| 3.5.2 | 模板列表 | "我的模板"页面展示所有模板 |
| 3.5.3 | 加载模板 | 发布页面从模板下拉选择，一键加载填写内容 |
| 3.5.4 | 模板管理 | 重命名、编辑、删除模板 |

### 步骤3.6：我的委托管理

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 3.6.1 | 委托列表页 | 分页展示，按状态Tab切换筛选 |
| 3.6.2 | 委托详情页 | 展示完整委托信息、状态标签、时间线、操作按钮 |
| 3.6.3 | 委托编辑 | "待接受"状态可编辑标题、描述、酬金、截止时间、图片 |
| 3.6.4 | 委托取消 | "待接受"和"进行中"状态可取消，二次确认，酬金退回 |
| 3.6.5 | 状态时间线 | 可视化展示委托从发布到完成/取消的状态变更时间线 |
| 3.6.6 | 委托搜索 | 在我的委托中按标题、状态搜索 |

---

## 第四阶段：任务大厅与接单系统

### 步骤4.1：任务大厅列表页

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 4.1.1 | 大厅页面 | 委托卡片列表，每页20条，下拉加载更多 |
| 4.1.2 | 委托卡片 | 展示：标题、分类图标、酬金、要求技能标签、截止时间倒计时、发布者昵称+信用等级、接单模式标识 |
| 4.1.3 | 倒计时 | JavaScript前端实现截止时间实时倒计时显示 |
| 4.1.4 | 空状态 | 无委托时展示引导文案和插画 |

### 步骤4.2：筛选与搜索

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 4.2.1 | 分类筛选 | 一级分类Tab + 二级分类下拉，联动筛选 |
| 4.2.2 | 酬金筛选 | 滑块选择酬金范围 |
| 4.2.3 | 关键词搜索 | 顶部搜索框，搜索标题和描述（MySQL全文索引或LIKE查询） |
| 4.2.4 | 排序 | 最新发布/酬金高低/即将截止/技能匹配度 |
| 4.2.5 | 筛选参数持久化 | URL参数保持筛选状态，支持分享链接 |

### 步骤4.3：委托详情页（帮手视角）

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 4.3.1 | 详情展示 | 完整描述（富文本渲染）、图片轮播放大、发布者信息卡片 |
| 4.3.2 | 发布者信息 | 昵称、头像、信用分+等级徽章、历史完成率 |
| 4.3.3 | 接单按钮 | 根据接单模式显示"立即接受"或"申请接单"按钮 |
| 4.3.4 | 黑名单过滤 | 如果发布者被当前用户拉黑，不显示该委托 |

### 步骤4.4：直接抢单

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 4.4.1 | 接单逻辑 | 事务操作：检查资格 → 更新委托状态 → 记录helper_id和接单时间 |
| 4.4.2 | 资格检查 | ①不能接受自己的委托；②当前进行中任务数不超上限；③信用分≥60；④未被封禁；⑤基础验证以上 |
| 4.4.3 | 二次确认 | 弹窗确认（展示委托摘要），确认后锁定 |
| 4.4.4 | 并发控制 | 使用数据库行锁或Redis分布式锁防止一单多抢 |
| 4.4.5 | 接单成功 | 通知委托人，触发"委托被接受"通知 |

### 步骤4.5：申请接单

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 4.5.1 | 申请页面 | 输入申请理由（100字以内），查看自己匹配的技能标签 |
| 4.5.2 | 提交申请 | 写入 `task_applications` 表 |
| 4.5.3 | 委托人查看申请 | 委托详情页展示申请列表（申请者昵称、信用分、技能标签、申请理由、申请时间） |
| 4.5.4 | 确认帮手 | 委托人在申请者中选择一人确认，委托锁定，其他申请自动拒绝 |
| 4.5.5 | 超时处理 | 委托人24小时内未确认，委托自动回到"待接受"状态，所有申请标记过期 |

---

## 第五阶段：任务执行与凭证提交

### 步骤5.1：数据库迁移——凭证相关表

```sql
-- 完成凭证表
CREATE TABLE task_evidences (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    helper_id BIGINT UNSIGNED NOT NULL COMMENT '提交者ID',
    description VARCHAR(500) NOT NULL COMMENT '完成说明',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 凭证图片表
CREATE TABLE evidence_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evidence_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evidence_id) REFERENCES task_evidences(id) ON DELETE CASCADE
);
```

### 步骤5.2：帮手"我的任务"列表

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 5.2.1 | 任务列表页 | 分页展示已接受的所有任务，按状态Tab切换 |
| 5.2.2 | 任务卡片 | 展示标题、酬金、状态标签、截止时间倒计时、发布者信息 |
| 5.2.3 | 进行中高亮 | 即将到期的任务红色标记提醒 |

### 步骤5.3：提交完成凭证

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 5.3.1 | 提交页面 | 完成说明输入框（10-500字），图片上传区域（1-9张） |
| 5.3.2 | 图片上传 | 复用图片上传组件，限制1-9张 |
| 5.3.3 | 服务端验证 | 验证状态为"进行中"、帮手身份、截止时间未过 |
| 5.3.4 | 提交逻辑 | 事务：创建凭证记录 + 保存图片 + 更新委托状态为"submitted" + 记录提交时间 |
| 5.3.5 | 提交成功 | 通知委托人"凭证已提交，请及时验收" |
| 5.3.6 | 不可修改 | 提交后凭证不可修改，页面展示"已提交"状态 |

### 步骤5.4：放弃任务

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 5.4.1 | 放弃操作 | "进行中"状态可放弃，填写放弃原因（可选） |
| 5.4.2 | 放弃处理 | 委托回到"待接受"状态 → 酬金退回委托人 → 帮手信用扣5分 |
| 5.4.3 | 累计惩罚 | 累计放弃3次 → 暂停接单权限7天 |

### 步骤5.5：定时任务——超时处理

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 5.5.1 | 创建定时命令 | `php artisan make:command CheckTaskDeadlines` |
| 5.5.2 | 超时检测逻辑 | 每分钟执行：查询 `status='in_progress' AND deadline < NOW()` 的委托 |
| 5.5.3 | 超时处理 | 自动取消任务 → 酬金退回委托人 → 帮手信用扣5分 → 发送通知 |
| 5.5.4 | 即将到期提醒 | 截止前24h/6h/1h各发送一次提醒通知 |
| 5.5.5 | 配置Cron | 在服务器Crontab中配置定时任务每分钟执行 |

---

## 第六阶段：资金系统

### 步骤6.1：数据库迁移——资金相关表

```sql
-- 用户钱包表
CREATE TABLE wallets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    balance INT UNSIGNED DEFAULT 0 COMMENT '可用余额(学友币)',
    frozen_balance INT UNSIGNED DEFAULT 0 COMMENT '冻结金额(学友币)',
    total_income INT UNSIGNED DEFAULT 0 COMMENT '累计收入',
    total_expense INT UNSIGNED DEFAULT 0 COMMENT '累计支出',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 交易记录表
CREATE TABLE transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL COMMENT '用户ID',
    task_id BIGINT UNSIGNED DEFAULT NULL COMMENT '关联委托ID',
    type ENUM('freeze','unfreeze','payment','refund','commission','bonus','adjustment')
        NOT NULL COMMENT '交易类型',
    amount INT NOT NULL COMMENT '金额(正数收入，负数支出)',
    balance_before INT NOT NULL COMMENT '交易前余额',
    balance_after INT NOT NULL COMMENT '交易后余额',
    description VARCHAR(500) DEFAULT NULL COMMENT '交易说明',
    operator_id BIGINT UNSIGNED DEFAULT NULL COMMENT '操作者ID(管理员手动调整时)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL,
    INDEX idx_user_time (user_id, created_at),
    INDEX idx_type (type)
);
```

### 步骤6.2：钱包核心服务

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 6.2.1 | 创建WalletService | 封装所有资金操作：冻结、解冻、转账、退款、佣金扣除 |
| 6.2.2 | 事务保证 | 所有资金操作必须在数据库事务中执行，确保原子性 |
| 6.2.3 | 余额快照 | 每笔交易记录before/after余额，用于审计追溯 |
| 6.2.4 | 新用户初始化 | 注册+基础验证后赠送50学友币（调用WalletService） |

### 步骤6.3：资金操作接口

| 方法 | 说明 | 调用场景 |
|------|------|----------|
| `freeze(userId, amount, taskId)` | 冻结资金 | 发布委托时 |
| `unfreeze(userId, amount, taskId)` | 解冻资金 | 取消委托/委托超时 |
| `transfer(fromUserId, toUserId, amount, taskId)` | 转账（含佣金扣除） | 确认付款时 |
| `refund(userId, amount, taskId)` | 退款 | 纠纷中退回委托人 |
| `commission(amount)` | 计算佣金 | 5%扣除 |
| `adjust(userId, amount, reason, operatorId)` | 管理员手动调整 | 补偿等场景 |

### 步骤6.4：验收与支付确认

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 6.4.1 | 查看凭证 | 委托人查看帮手提交的完成说明和凭证图片 |
| 6.4.2 | 确认付款 | 事务操作：解冻酬金 → 扣除5%佣金 → 净额转入帮手余额 → 更新委托状态为"completed" |
| 6.4.3 | 拒绝付款 | 引导进入协商流程（私信沟通），提供"申请仲裁"入口 |
| 6.4.4 | 自动确认 | 定时任务：凭证提交后24小时委托人未操作 → 自动确认付款 |

### 步骤6.5：用户钱包页面

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 6.5.1 | 钱包首页 | 展示可用余额、冻结金额、累计收入/支出 |
| 6.5.2 | 交易记录 | 分页列表，支持按类型、时间筛选 |
| 6.5.3 | 交易详情 | 每条交易点击展开详情（关联委托、金额变化、时间） |
| 6.5.4 | 模拟标识 | 页面显著展示"模拟交易平台，仅用于教学演示"提示 |

### 步骤6.6：定时任务——自动确认

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 6.6.1 | 自动确认命令 | `php artisan make:command AutoConfirmTasks` |
| 6.6.2 | 检测逻辑 | 查询 `status='submitted' AND submitted_at < NOW() - INTERVAL 24 HOUR` |
| 6.6.3 | 执行确认 | 自动调用确认付款逻辑，通知双方 |

---

## 第七阶段：私信沟通系统

### 步骤7.1：数据库迁移——私信表

```sql
CREATE TABLE messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id BIGINT UNSIGNED NOT NULL COMMENT '发送者ID',
    receiver_id BIGINT UNSIGNED NOT NULL COMMENT '接收者ID',
    task_id BIGINT UNSIGNED DEFAULT NULL COMMENT '关联委托ID',
    content TEXT NOT NULL COMMENT '消息内容',
    message_type ENUM('text','image','system') DEFAULT 'text' COMMENT '消息类型',
    is_read TINYINT DEFAULT 0 COMMENT '接收者是否已读',
    read_at TIMESTAMP NULL DEFAULT NULL COMMENT '阅读时间',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL,
    INDEX idx_conversation (sender_id, receiver_id),
    INDEX idx_task (task_id)
);
```

### 步骤7.2：私信功能实现

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 7.2.1 | 联系人列表 | 展示私信过的好友列表（按最后消息时间排序），显示未读数 |
| 7.2.2 | 聊天页面 | 消息气泡（区分发送/接收颜色）、时间戳、自动滚到底部 |
| 7.2.3 | 发送消息 | AJAX发送，支持文本内容 |
| 7.2.4 | 关联委托 | 聊天窗口顶部展示关联委托摘要卡片 |
| 7.2.5 | 快捷入口 | 从委托详情页点击"联系TA"直接进入该委托的聊天 |
| 7.2.6 | 未读计数 | 顶部导航栏消息图标显示总未读数 |

### 步骤7.3：WebSocket实时通信（可选进阶）

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 7.3.1 | 配置Laravel Echo | 安装 `laravel-echo` 和 `pusher-js` |
| 7.3.2 | 配置Pusher | 或自建WebSocket服务器（Laravel Reverb） |
| 7.3.3 | 实时消息推送 | 新消息通过WebSocket实时推送到接收者页面 |
| 7.3.4 | 降级方案 | WebSocket不可用时降级为定时AJAX轮询（每5秒检查新消息） |

### 步骤7.4：私信安全

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 7.4.1 | 权限校验 | 仅委托人和帮手可以互发消息（关联到具体委托） |
| 7.4.2 | 黑名单检查 | 被拉黑用户无法发送私信 |
| 7.4.3 | 敏感信息提醒 | 检测到手机号/微信号等时提示注意隐私安全 |
| 7.4.4 | 举报功能 | 可举报骚扰消息 |

---

## 第八阶段：评价与信用体系

### 步骤8.1：数据库迁移——评价表

```sql
CREATE TABLE reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    reviewer_id BIGINT UNSIGNED NOT NULL COMMENT '评价者ID',
    reviewee_id BIGINT UNSIGNED NOT NULL COMMENT '被评价者ID',
    -- 委托人评价帮手
    quality_rating TINYINT DEFAULT NULL COMMENT '完成质量 1-5',
    attitude_rating TINYINT DEFAULT NULL COMMENT '沟通态度 1-5',
    punctuality_rating TINYINT DEFAULT NULL COMMENT '守时程度 1-5(委托人评帮手)',
    -- 帮手评价委托人
    accuracy_rating TINYINT DEFAULT NULL COMMENT '描述准确 1-5(帮手评委托人)',
    payment_rating TINYINT DEFAULT NULL COMMENT '付款及时 1-5(帮手评委托人)',
    -- 共有
    overall_rating TINYINT NOT NULL COMMENT '总体评分 1-5',
    content VARCHAR(500) DEFAULT NULL COMMENT '文字评价',
    is_anonymous TINYINT DEFAULT 1 COMMENT '是否匿名展示',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (task_id, reviewer_id, reviewee_id)
);

-- 评价申诉表
CREATE TABLE review_appeals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    review_id BIGINT UNSIGNED NOT NULL,
    appellant_id BIGINT UNSIGNED NOT NULL COMMENT '申诉人ID',
    reason VARCHAR(500) NOT NULL COMMENT '申诉理由',
    evidence JSON DEFAULT NULL COMMENT '证据图片路径',
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_id BIGINT UNSIGNED DEFAULT NULL COMMENT '处理管理员ID',
    admin_note VARCHAR(500) DEFAULT NULL COMMENT '处理备注',
    processed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (appellant_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 信用分变动记录表
CREATE TABLE credit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    change_amount INT NOT NULL COMMENT '变动值(正加负减)',
    score_before INT NOT NULL,
    score_after INT NOT NULL,
    reason VARCHAR(500) NOT NULL COMMENT '变动原因',
    related_task_id BIGINT UNSIGNED DEFAULT NULL COMMENT '关联委托',
    operator_id BIGINT UNSIGNED DEFAULT NULL COMMENT '操作管理员ID',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 步骤8.2：评价功能

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 8.2.1 | 评价邀请通知 | 交易完成后，系统向双方发送评价邀请 |
| 8.2.2 | 评价页面 | 根据角色展示对应的评价维度星评+文字评价 |
| 8.2.3 | 双向盲评 | 提交自己的评价后才能看到对方的评价 |
| 8.2.4 | 提交评价 | 验证：状态为"completed"、未评价过、7天有效期 |
| 8.2.5 | 信用分更新 | 评价提交后自动更新信用分：完成交易+2，5星额外+1 |
| 8.2.6 | 自动默认好评 | 定时任务：7天未评价自动生成默认好评 |

### 步骤8.3：评价展示

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 8.3.1 | 用户主页评价列表 | 分页展示收到的评价（匿名显示），含各维度平均分 |
| 8.3.2 | 评价详情 | 展示评分星级、文字内容、关联委托摘要、时间 |
| 8.3.3 | 评价统计 | 各维度平均分雷达图、评价分布柱状图 |

### 步骤8.4：信用分服务

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 8.4.1 | 创建CreditService | 封装所有信用分操作：加分、扣分、等级计算 |
| 8.4.2 | 等级计算 | 根据分数区间映射信用等级（excellent/good/normal/poor） |
| 8.4.3 | 信用日志 | 每次变动写入 `credit_logs` 表 |
| 8.4.4 | 信用分展示 | 用户主页 + 委托卡片 + 评价页面展示信用分和等级徽章 |

### 步骤8.5：评价申诉

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 8.5.1 | 申诉入口 | 在收到的评价下方点击"申诉" |
| 8.5.2 | 提交申诉 | 填写申诉理由、上传证据截图 |
| 8.5.3 | 管理员处理 | 后台审核申诉，裁定维持/删除评价 |
| 8.5.4 | 申诉结果通知 | 处理完成后通知申诉人 |

---

## 第九阶段：仲裁系统

### 步骤9.1：数据库迁移——仲裁表

```sql
CREATE TABLE arbitrations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL UNIQUE,
    initiator_id BIGINT UNSIGNED NOT NULL COMMENT '发起人ID',
    initiator_type ENUM('client','helper') NOT NULL COMMENT '发起人角色',
    reason VARCHAR(1000) NOT NULL COMMENT '仲裁申请理由',
    evidence JSON DEFAULT NULL COMMENT '补充证据图片',
    -- 系统建议
    system_suggestion_ratio TINYINT DEFAULT NULL COMMENT '系统建议帮手获得比例 0-100',
    system_suggestion_note TEXT DEFAULT NULL COMMENT '系统建议说明',
    -- 管理员裁定
    final_ratio TINYINT DEFAULT NULL COMMENT '最终裁定帮手获得比例 0-100',
    admin_id BIGINT UNSIGNED DEFAULT NULL COMMENT '裁定管理员ID',
    admin_note TEXT DEFAULT NULL COMMENT '裁定理由',
    status ENUM('pending_negotiation','system_suggested','pending_admin','resolved')
        DEFAULT 'pending_negotiation',
    suggested_at TIMESTAMP NULL DEFAULT NULL COMMENT '系统建议生成时间',
    resolved_at TIMESTAMP NULL DEFAULT NULL COMMENT '裁定完成时间',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (initiator_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
);
```

### 步骤9.2：仲裁申请

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 9.2.1 | 申请入口 | 委托详情页"申请仲裁"按钮 |
| 9.2.2 | 申请表单 | 填写申请理由、上传补充证据图片 |
| 9.2.3 | 前置条件 | 检查：①委托状态为"submitted"或"dispute"；②非本人正在仲裁中；③已尝试过私信协商 |
| 9.2.4 | 创建仲裁 | 事务：创建仲裁记录 → 更新委托状态为"dispute" → 通知对方 → 通知管理员 |

### 步骤9.3：系统标准化建议（第一层）

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 9.3.1 | 证据分析 | 分析：凭证图片数量、凭证文字长度、私信沟通完整性 |
| 9.3.2 | 建议计算 | 根据规则生成建议分账比例并写入仲裁记录 |
| 9.3.3 | 通知双方 | 通知委托人和帮手查看系统建议 |
| 9.3.4 | 双方回应 | 12小时内：双方均接受→自动分账；任一方拒绝→进入管理员终裁 |
| 9.3.5 | 超时处理 | 12小时超时视为接受系统建议 |

### 步骤9.4：管理员终裁（第二层）

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 9.4.1 | 后台仲裁列表 | 管理员查看待处理和已处理的仲裁案件 |
| 9.4.2 | 案件详情页 | 展示完整证据链：委托信息、双方信息、私信记录、凭证、系统建议 |
| 9.4.3 | 裁定操作 | 选择分账比例（0%-100%，步长10%），填写裁定理由（必填） |
| 9.4.4 | 执行裁定 | 事务：按比例资金划转 → 更新仲裁状态 → 更新委托状态 → 更新信用分 |
| 9.4.5 | 通知双方 | 裁定结果通知委托人和帮手 |

### 步骤9.5：仲裁定时任务

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 9.5.1 | 超时推进 | 12小时未回应系统建议，自动推进到管理员终裁 |
| 9.5.2 | 提醒通知 | 管理员超过24小时未处理，发送提醒 |

---

## 第十阶段：消息通知系统

### 步骤10.1：数据库迁移——通知表

```sql
CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL COMMENT '接收者ID',
    type VARCHAR(50) NOT NULL COMMENT '通知类型',
    title VARCHAR(200) NOT NULL COMMENT '通知标题',
    content TEXT DEFAULT NULL COMMENT '通知内容',
    data JSON DEFAULT NULL COMMENT '附加数据(关联ID等)',
    is_read TINYINT DEFAULT 0,
    read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read, created_at)
);

-- 通知偏好设置表
CREATE TABLE notification_preferences (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    task_notify TINYINT DEFAULT 1 COMMENT '交易通知',
    dispute_notify TINYINT DEFAULT 1 COMMENT '仲裁通知',
    review_notify TINYINT DEFAULT 1 COMMENT '评价通知',
    system_notify TINYINT DEFAULT 1 COMMENT '系统通知',
    message_notify TINYINT DEFAULT 1 COMMENT '私信通知',
    quiet_start TIME DEFAULT NULL COMMENT '免打扰开始',
    quiet_end TIME DEFAULT NULL COMMENT '免打扰结束',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 步骤10.2：通知服务

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 10.2.1 | 创建NotificationService | 统一的通知创建接口 `createNotification(userId, type, title, content, data)` |
| 10.2.2 | 通知触发点 | 在以下场景触发通知：委托被接受、凭证提交、付款完成、仲裁申请、仲裁结果、收到评价、新私信等 |
| 10.2.3 | 通知聚合 | 同类通知短时间内的多条合并为一条（如"收到3条新私信"） |

### 步骤10.3：通知展示

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 10.3.1 | 通知图标 | 顶部导航栏铃铛图标 + 未读数红色角标 |
| 10.3.2 | 通知下拉列表 | 点击图标展开，展示最近20条通知，未读加粗 |
| 10.3.3 | 标记已读 | 点击单条或"全部已读" |
| 10.3.4 | 点击跳转 | 点击通知跳转到对应页面（委托详情、聊天、评价页等） |
| 10.3.5 | 通知中心 | 完整通知历史分页列表，支持按类型筛选 |

### 步骤10.4：通知偏好设置

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 10.4.1 | 偏好页面 | 个人设置中的通知偏好Tab |
| 10.4.2 | 开关控制 | 各类型通知的开启/关闭开关（仲裁通知不可关闭） |
| 10.4.3 | 免打扰 | 设置免打扰时间段 |

---

## 第十一阶段：后台管理系统

### 步骤11.1：后台基础框架

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 11.1.1 | 后台路由 | `/admin` 前缀，独立路由组，Admin中间件 |
| 11.1.2 | 后台布局 | 左侧菜单 + 顶部导航 + 内容区，使用AdminLTE或自定义模板 |
| 11.1.3 | 管理员认证 | 独立的后台登录页，管理员中间件校验 |
| 11.1.4 | 操作日志 | 所有管理员操作记录到日志表 |

### 步骤11.2：仪表盘

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 11.2.1 | 概览卡片 | 今日新增委托、今日完成、待处理仲裁、活跃用户、平台收入 |
| 11.2.2 | 趋势图 | 近7天/30天数据趋势（使用Chart.js） |
| 11.2.3 | 分类统计 | 各类委托占比 |

### 步骤11.3：用户管理

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 11.3.1 | 用户列表 | 分页+搜索+筛选（验证状态、信用等级、注册时间） |
| 11.3.2 | 用户详情 | 完整信息+交易记录+评价记录+信用变动记录 |
| 11.3.3 | 身份审核 | 审核学生证认证，通过/驳回 |
| 11.3.4 | 信用调整 | 手动增减信用分（需填写理由） |
| 11.3.5 | 封禁管理 | 封禁/解封用户（设置时长+原因） |

### 步骤11.4：委托管理

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 11.4.1 | 委托列表 | 全部委托分页+搜索+筛选 |
| 11.4.2 | 委托详情 | 完整信息+状态历史 |
| 11.4.3 | 违规检测 | 自动检测违禁词，标记"待审核" |
| 11.4.4 | 强制下架 | 下架+通知发布者 |

### 步骤11.5：仲裁管理（核心）

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 11.5.1 | 仲裁列表 | 待处理/已处理分Tab |
| 11.5.2 | 案件详情 | 完整证据展示：委托信息、双方信息、私信记录、凭证、系统建议 |
| 11.5.3 | 裁定界面 | 分账比例滑块（0%-100%，步长10%），理由输入框 |
| 11.5.4 | 裁定执行 | 一键执行资金划转+状态更新+通知双方 |

### 步骤11.6：其他后台管理

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 11.6.1 | 资金管理 | 交易流水查询、用户余额查询、佣金统计 |
| 11.6.2 | 评价管理 | 评价列表、申诉处理、刷评检测 |
| 11.6.3 | 公告管理 | 发布/编辑/删除/置顶/定时发布 |
| 11.6.4 | 分类管理 | 分类增删改查、排序 |
| 11.6.5 | 系统设置 | 佣金比例、委托上限、信用规则等参数配置 |

---

## 第十二阶段：辅助功能 + 优化 + 测试

### 步骤12.1：辅助功能完善

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 12.1.1 | 黑名单功能 | 加入黑名单/移除黑名单/黑名单效果（不能接单、不能私信） |
| 12.1.2 | 收藏/关注 | 关注用户/取消关注/关注列表 |
| 12.1.3 | 帮助中心 | 静态页面：新手指南、FAQ、平台规则、安全提示 |
| 12.1.4 | 意见反馈 | 反馈提交+管理后台查看 |
| 12.1.5 | 委托草稿清理 | 定时任务清理30天以上草稿 |

### 步骤12.2：安全加固

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 12.2.1 | CSRF保护 | Laravel内置CSRF Token |
| 12.2.2 | XSS防护 | 所有用户输入HTML转义后输出 |
| 12.2.3 | SQL注入防护 | 全部使用Eloquent ORM参数绑定 |
| 12.2.4 | 文件上传 | 白名单校验（仅允许图片类型）、文件大小限制、重命名存储 |
| 12.2.5 | 权限校验 | 每个Controller方法检查操作权限 |
| 12.2.6 | 频率限制 | 关键接口（登录、注册、发布）使用Laravel Rate Limiting |

### 步骤12.3：性能优化

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 12.3.1 | 数据库索引 | 检查并优化高频查询的索引 |
| 12.3.2 | Redis缓存 | 分类列表、系统配置等高频读取数据使用Redis缓存 |
| 12.3.3 | 图片懒加载 | 列表页图片懒加载 |
| 12.3.4 | 分页优化 | 大偏移量使用游标分页 |
| 12.3.5 | N+1查询 | 使用Eager Loading解决N+1查询问题 |

### 步骤12.4：测试

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 12.4.1 | 单元测试 | 对WalletService、CreditService、TaskService等核心服务编写单元测试 |
| 12.4.2 | 功能测试 | 对核心流程编写Feature Test（注册、发布委托、接单、支付、仲裁） |
| 12.4.3 | 边界测试 | 并发接单、余额不足、超时处理、违规操作等边界场景 |
| 12.4.4 | 手动测试 | 完整走通所有业务流程，记录Bug并修复 |
| 12.4.5 | 数据填充 | 编写Factory和Seeder，填充测试数据用于演示和测试 |

---

## 第十三阶段：部署上线

### 步骤13.1：服务器准备

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 13.1.1 | 购买服务器 | 云服务器（阿里云/腾讯云），建议2核4G起步 |
| 13.1.2 | 购买域名 | 注册域名并备案（国内服务器必须） |
| 13.1.3 | 配置SSL证书 | 申请免费SSL证书（Let's Encrypt），配置HTTPS |

### 步骤13.2：环境部署

| 子步骤 | 任务 | 详细说明 |
|--------|------|----------|
| 13.2.1 | 安装LNMP环境 | Nginx + PHP 8.x + MySQL 8.0 + Redis |
| 13.2.2 | 配置Nginx | 配置虚拟主机、HTTPS重定向、伪静态规则 |
| 13.2.3 | 配置PHP-FPM | 调整进程数、超时时间 |
| 13.2.4 | 部署代码 | Git clone代码到服务器，composer install |
| 13.2.5 | 配置.env | 生产环境数据库、Redis、邮件等配置 |
| 13.2.6 | 数据库迁移 | `php artisan migrate --seed` |
| 13.2.7 | 配置Cron | 添加Laravel定时任务Crontab |
| 13.2.8 | 配置队列 | 配置Supervisor管理Laravel队列进程 |

### 步骤13.3：上线检查清单

| 检查项 | 说明 |
|--------|------|
| APP_DEBUG=false | 关闭调试模式 |
| APP_ENV=production | 生产环境 |
| 数据库密码强度 | 使用强密码 |
| 文件权限 | storage/ 和 bootstrap/cache/ 正确权限 |
| composer依赖 | 仅安装生产依赖 `--no-dev` |
| 定时任务 | Cron正确配置 |
| 队列进程 | Supervisor正常运行 |
| SSL证书 | HTTPS正常 |
| 备份策略 | 数据库每日自动备份已配置 |
| 邮件服务 | 验证码邮件能正常发送 |

---

## 步骤依赖关系图

```
阶段依赖关系（箭头表示"依赖于"）：

第一阶段 ──→ 第二阶段 ──→ 第三阶段 ──→ 第四阶段 ──→ 第五阶段
  │                                    │                │
  │                                    │                │
  └────────────────────────────────────┼────────────────┤
                                       │                │
                                       ▼                ▼
                                    第六阶段 ←──── 第七阶段
                                       │                │
                                       │                │
                                       ▼                ▼
                                    第八阶段 ←──── 第九阶段
                                       │
                                       ▼
                                    第十阶段
                                       │
                                       ▼
                                    第十一阶段
                                       │
                                       ▼
                                    第十二阶段
                                       │
                                       ▼
                                    第十三阶段
```

### 可并行开发的模块

以下模块之间耦合度较低，可在基础框架搭建完成后并行开发：

| 并行组 | 包含模块 | 说明 |
|--------|----------|------|
| **A组** | 第二阶段（用户系统）| 基础，需最先完成 |
| **B组** | 第三阶段（委托发布）+ 第四阶段（任务大厅）| A组完成后可开始 |
| **C组** | 第五阶段（任务执行）+ 第六阶段（资金系统）| B组完成后可开始 |
| **D组** | 第七阶段（私信）| B组完成后可开始，独立性强 |
| **E组** | 第八阶段（评价）+ 第九阶段（仲裁）| C组完成后可开始 |
| **F组** | 第十阶段（通知）+ 第十一阶段（后台管理）| 与其他阶段同步推进 |

---

## 开发建议

1. **先用Laravel的MVC把基本骨架搭好**，不要一开始就追求完美架构
2. **每个阶段完成后进行手动测试**，确认核心流程跑通再进入下一阶段
3. **资金相关的代码（第六阶段和第九阶段）必须加数据库事务**，这是最容易出Bug的地方
4. **定时任务尽早配置**（超时检测、自动确认），这些是系统自动化运行的关键
5. **使用Git进行版本管理**，每个阶段完成后打一个Tag
6. **优先完成核心闭环**（发布→接单→提交→确认→评价），再补充辅助功能
