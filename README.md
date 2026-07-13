# AV8X 项目说明与搭建教程

AV8X 是一个基于 **原生 PHP + MySQL** 的内容站项目，前台提供视频、图集、小说、资讯、VIP 会员等能力，后台同时包含 **管理员后台**、**广告主后台**、**推广员后台**，并接入了 **邮件验证码、短信验证码、Telegram 通知、Google Authenticator 双重验证、支付回调、PWA** 等功能。

这份文档基于当前仓库代码整理，重点覆盖：

1. 项目定位与整体架构
2. 目录结构与核心模块说明
3. 本地/服务器搭建步骤
4. 数据库准备要求
5. 第三方服务配置方式
6. 定时任务、Webhook、部署和运维注意事项

---

## 1. 项目概览

### 1.1 项目包含的角色

| 角色 | 入口 | 说明 |
| --- | --- | --- |
| 普通用户 | `/index.php`、`/home.php` | 浏览视频、图集、小说、文章，注册/登录，购买 VIP |
| 管理员 | `/admin/login.php` | 管理内容、广告、分类、标签、主题、推广员、财务、系统设置 |
| 广告主 | `/adv/login.php` | 创建广告、管理投放、查看消费、管理素材、配置安全 |
| 推广员 | `/promoter/login.php` | 查看推广数据、推广二维码、下级推广员、账户安全 |

### 1.2 主要能力

- **内容站前台**：视频、图集、小说、SEO 文章、搜索、排行、收藏、历史记录
- **用户系统**：注册、登录、找回密码、邮箱/短信验证码、个人中心
- **VIP 系统**：VIP 套餐下单、支付回调、会员时长叠加
- **广告系统**：广告主管理、广告审核、广告点击统计、消费统计
- **推广系统**：推广码、推广链接、访问/点击/观看统计、佣金计算
- **消息通知**：Telegram 频道/群组/个人消息通知
- **安全机制**：Google Authenticator 双重验证、基础反爬、验证码校验
- **内容运营**：AI 文章、AI 小说、爬虫/定时任务、PWA 支持

### 1.3 技术栈

| 类别 | 实际使用 |
| --- | --- |
| 后端语言 | PHP 8.0+（代码中使用了 `match` 等新语法） |
| 数据库 | MySQL / MariaDB |
| 数据访问 | PDO + mysqli 混用 |
| 依赖管理 | Composer |
| 邮件 | PHPMailer |
| 双重验证 | Google Authenticator（自带类库） |
| 即时通知 | Telegram Bot API |
| 验证码 | 邮件验证码、短信验证码 |
| 支付 | 易支付风格接口（下单 + 异步回调） |
| 前端资源 | 原生 HTML/CSS/JS + CDN 版 Tailwind / Font Awesome / Chart.js |
| PWA | `manifest.json` + `sw.js` |

---

## 2. 整体架构说明

### 2.1 请求入口

项目没有使用 Laravel、ThinkPHP、Symfony 之类框架，属于 **多入口 PHP 页面直出架构**：

- 每个页面都是独立入口，例如 `home.php`、`video.php`、`vip.php`
- 公共配置由 `config.php` 统一加载
- 公共函数位于 `inc/functions.php`
- 前台公共头尾位于 `inc/front_header.php`、`inc/front_footer.php`
- 各后台通过各自的 `header.php` / `config.php` 完成鉴权和布局

### 2.2 数据流简述

1. 浏览器访问某个 PHP 页面
2. 页面 `require_once config.php`
3. `config.php` 建立数据库连接、加载公共函数与安全逻辑
4. 页面自行查询数据表并渲染 HTML
5. 某些动作会写入日志表，例如：
   - `visit_logs`
   - `video_views`
   - `ad_clicks`
   - `promoter_visits`
   - `recharge_orders`

### 2.3 当前代码里的几个重要特点

- **域名、回调地址、通知地址部分为硬编码**，部署到新域名前需要逐一替换
- **敏感配置目前直接写在 PHP 文件中**，上线前必须全部更换
- **数据库结构未随仓库提供迁移文件**，搭建时必须准备现成 SQL 结构/数据
- **部分第三方配置来源不统一**：
  - `config.php` / `config_protected.php`
  - `site_settings` 表
  - `finance_config` 表

---

## 3. 目录结构与模块说明

下面按当前仓库真实结构列出关键目录与职责。

### 3.1 根目录主要页面

| 路径 | 作用 |
| --- | --- |
| `index.php` | 资讯聚合首页 |
| `home.php` | 主内容首页，按分类/主题展示视频、图集、小说 |
| `video.php` | 视频详情页 |
| `gallery.php` / `gallery_detail.php` | 图集列表 / 详情 |
| `novels.php` / `novel_detail.php` / `novel_chapter.php` | 小说列表 / 详情 / 章节阅读 |
| `articles.php` / `ai_articles.php` | 文章列表 / AI 文章 |
| `search.php` | 站内搜索 |
| `rank.php` | 排行榜 |
| `vip.php` | VIP 页面 |
| `login.php` / `register.php` / `logout.php` | 用户登录 / 注册 / 退出 |
| `forgot_password.php` / `ajax_reset_password.php` | 找回密码 |
| `profile.php` / `setting.php` | 用户中心 / 账号设置 |
| `favorites.php` / `history.php` | 收藏 / 历史记录 |

### 3.2 管理后台 `admin/`

管理员后台负责全站运营与配置：

- `admin/index.php`：仪表盘
- `admin/videos.php`：视频管理
- `admin/galleries.php`：图集管理
- `admin/novel_books.php`、`admin/novel_chapters.php`：小说与章节管理
- `admin/categories.php`、`admin/tags.php`、`admin/themes.php`、`admin/actresses.php`：基础内容分类维护
- `admin/ads.php`、`admin/ads_review.php`、`admin/advertisers.php`：广告系统管理
- `admin/promoters.php`、`admin/promoter_review.php`：推广员管理与审核
- `admin/finance.php`、`admin/withdraw_review.php`：财务与提现审核
- `admin/settings.php`、`admin/support.php`：系统设置与客服

### 3.3 广告主后台 `adv/`

广告主后台用于投放和管理广告：

- `adv/index.php`：广告主仪表盘
- `adv/create_ad.php`：新建广告
- `adv/ads.php`：广告列表
- `adv/analytics.php`：投放数据分析
- `adv/recharge.php`、`adv/finance.php`：账户余额与消费记录
- `adv/materials.php`：素材管理
- `adv/security.php`：密码与双重验证设置
- `adv/login.php`、`adv/login_verify.php`：登录与 Google 二次验证

### 3.4 推广员后台 `promoter/`

推广系统主要围绕推广码、访问/点击/观看统计和佣金：

- `promoter/index.php`：推广总览
- `promoter/stats.php`：详细统计
- `promoter/account.php`：账户信息
- `promoter/qrcode.php`：推广二维码与推广内容
- `promoter/sub_promoters.php`：下级推广员
- `promoter/settings.php`：安全设置与绑定
- `promoter/register.php`、`promoter/login.php`：注册与登录

### 3.5 公共代码 `inc/`

| 文件 | 作用 |
| --- | --- |
| `inc/functions.php` | UA 解析、日志记录、访问统计、反爬判断等公共函数 |
| `inc/security.php` | 公共安全逻辑 |
| `inc/front_header.php` / `inc/front_footer.php` | 前台公共头尾 |
| `inc/email.php` / `inc/mail_smtp.php` | 邮件发送 |
| `inc/telegram.php` | Telegram 发送与业务通知 |
| `inc/GoogleAuthenticator.php` | 双重验证工具类 |
| `inc/check_verified.php` | 前台验证检查 |
| `inc/popup_ad.php` | 弹窗广告渲染 |

### 3.6 API 与异步接口

| 路径 | 作用 |
| --- | --- |
| `api/create_vip_order.php` | 创建 VIP 订单 |
| `api/vip_notify.php` | 支付异步回调 |
| `send_email_code.php` | 发送邮箱验证码 |
| `send_sms_code.php` | 发送短信验证码 |
| `ajax_send_code.php` / `ajax_send_reset_code.php` | 验证码发送接口 |
| `ajax_register.php` | 注册接口 |
| `ajax_reset_password.php` | 重置密码接口 |
| `ajax_visitor_log.php` | 访客行为记录 |
| `ajax_record_promotion.php` | 推广记录 |

### 3.7 机器人、PWA 与运维脚本

- `telegram_webhook.php`：Telegram Bot Webhook 入口
- `telegram_support_bot.php`：客服/机器人相关逻辑
- `cron_articles.php`：定时生成文章
- `crawl_novel.php`：小说抓取相关脚本
- `manifest.json`：PWA 配置
- `sw.js`：Service Worker

---

## 4. 关键业务模块详解

### 4.1 用户与内容浏览

普通用户可以：

- 注册、登录、找回密码
- 浏览首页推荐内容
- 查看视频、图集、小说详情
- 使用搜索、收藏、历史、排行榜
- 购买 VIP 查看完整内容

与此相关的核心表一般包括：

- `website_users`
- `favorites`
- `watch_history`
- `reading_history`
- `verification_codes`
- `vip_users`

### 4.2 VIP 与支付

VIP 支付流程如下：

1. 前端调用 `api/create_vip_order.php`
2. 接口写入 `recharge_orders`
3. 生成支付网关 URL 并返回前端
4. 用户完成付款后，支付平台回调 `api/vip_notify.php`
5. 回调校验签名和金额
6. 更新订单状态并写入/更新 `vip_users`

当前默认套餐：

- `monthly`
- `seasonal`
- `yearly`

### 4.3 广告系统

广告主创建广告后，通常会经历：

1. 注册/登录广告主后台
2. 创建广告
3. 管理员审核广告
4. 前台展示广告位
5. 用户点击广告
6. 系统记录 `ad_clicks`、消耗金额、相关财务流水

常见表：

- `advertisers`
- `ads`
- `ad_materials`
- `ad_clicks`
- `ad_consumption`
- `fund_logs`
- `recharge_logs`

### 4.4 推广系统

推广系统围绕 `ref` 参数与推广码运行：

- 用户通过 `?ref=推广码` 访问时，系统会记录推广来源
- 推广访问、广告点击、视频观看会累计到推广员数据
- 推广员可以查看访问量、停留时长、广告点击、视频观看和佣金
- 用户注册时如果带推广码，可能自动建立推广链路

常见表：

- `promoters`
- `promoter_visits`
- `promo_links`
- `promoter_materials`
- `visit_logs`
- `video_views`
- `fund_logs`
- `withdraw_logs`

### 4.5 Telegram 通知与 Bot

项目存在两类 Telegram 逻辑：

1. `inc/telegram.php`
   - 用于发送新视频、新图集、新小说、访问、广告点击等通知
   - 配置来源主要是 `site_settings`

2. `includes/telegram.php` + `telegram_webhook.php`
   - 用于广告主绑定 Telegram 账号
   - 支持通过机器人命令查看广告、创建广告、暂停/恢复广告、查看统计
   - 配置来源主要是 `finance_config`

这也意味着部署时要同时检查：

- `site_settings`
- `finance_config`
- Webhook 地址

### 4.6 双重验证

管理员、广告主、推广员都集成了 Google Authenticator：

- 管理员：`admin/login.php`
- 广告主：`adv/login_verify.php`
- 推广员：`promoter/login.php` / `promoter/settings.php`

如果服务器时间不准确，2FA 很容易验证失败，因此必须开启 NTP 时间同步。

---

## 5. 运行环境要求

建议环境如下：

| 项目 | 建议版本 |
| --- | --- |
| Linux | Ubuntu 22.04 / Debian 12 / CentOS Stream 9 |
| PHP | 8.0 ~ 8.2 |
| MySQL | 5.7+ / MariaDB 10.5+ |
| Web 服务器 | Nginx 或 Apache |
| Composer | 2.x |

### 5.1 必须启用的 PHP 扩展

- `pdo_mysql`
- `mysqli`
- `curl`
- `mbstring`
- `json`
- `openssl`
- `session`
- `fileinfo`

### 5.2 建议开启的 PHP 配置

- `allow_url_fopen = On`
- `date.timezone = Asia/Shanghai`
- `display_errors = Off`
- `log_errors = On`

项目根目录当前还有 `.user.ini`：

```ini
open_basedir=/path/to/your-project/:/tmp/
```

如果你更换部署路径，需要同步调整这项限制。

---

## 6. 搭建前必须知道的事

### 6.1 仓库里没有数据库迁移文件

当前仓库 **没有提供 SQL 初始化脚本、migration、seed 文件**。  
这意味着你无法只靠 `git clone` 就完成启动，必须额外准备：

1. 一份现有可用的数据库结构导出
2. 必要的基础数据
3. 后台管理员账号
4. `site_settings` / `finance_config` 等配置数据

如果你没有线上库的导出文件，建议先从现网导出。以下库名只是占位符示例，请替换成你自己的真实数据库名：

```bash
mysqldump -u root -p --routines --triggers --single-transaction <your_database_name> > av8x.sql
```

### 6.2 仓库中存在硬编码敏感配置

当前代码中已有真实样式的数据库、SMTP、短信、API Key、支付配置写法。  
**不要直接复用仓库里的现有值**，上线前必须全部更换为你自己的：

- 数据库账号密码
- SMTP 账号与应用专用密码
- 短信平台账号
- Telegram Bot Token / Chat ID
- 支付商户号与密钥
- DeepSeek API Key
- 验证用 secret

---

## 7. 本地 / 服务器搭建步骤

以下步骤适合 Linux 服务器，也适合本地宝塔、LNMP、LAMP 环境。

### 7.1 获取代码

```bash
cd /path/to/wwwroot
git clone <你的仓库地址> your-project
cd your-project
```

### 7.2 安装 PHP 依赖

```bash
composer install
```

当前 `composer.json` 里最明确的依赖是：

- `phpmailer/phpmailer`

### 7.3 准备数据库

1. 创建数据库
2. 导入现有 SQL
3. 创建专用数据库用户
4. 给该用户分配权限

示例（以下数据库名、用户名、主机均为占位符）：

```sql
CREATE DATABASE your_database_name DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'your_database_user'@'localhost' IDENTIFIED BY 'replace_with_a_strong_password';
GRANT ALL PRIVILEGES ON your_database_name.* TO 'your_database_user'@'localhost';
FLUSH PRIVILEGES;
```

导入结构与数据：

```bash
mysql -u your_database_user -p your_database_name < av8x.sql
```

### 7.4 修改主配置

当前项目核心配置入口为：

- `config.php`
- `config_protected.php`

至少需要检查并替换：

- `DB_HOST`
- `DB_USER`
- `DB_PASS`
- `DB_NAME`
- `VERIFY_SECRET`
- `DEEPSEEK_API_KEY`
- `SMTP_*`
- `PAY_*`

如果你要保留现有结构，推荐做法是：

1. 将真实配置写到 `config_protected.php`
2. `config.php` 只保留读取逻辑
3. 不把真实密钥提交回 Git

### 7.5 准备上传与日志目录

根据当前代码，至少要确认这些目录存在且 PHP 有写权限：

- `uploads/`
- `uploads/novels/`
- `logs/`

建议：

```bash
mkdir -p uploads uploads/novels logs
chmod -R 775 uploads logs
```

### 7.6 配置站点根目录

将 Web 根目录指向：

```text
/path/to/your-project
```

默认首页建议顺序：

```text
index.php index.html
```

### 7.7 Nginx 配置示例

```nginx
server {
    listen 80;
    server_name example.com www.example.com;
    root /path/to/your-project;
    index index.php index.html;

    client_max_body_size 100m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass 127.0.0.1:9000;
    }

    location ~* \.(jpg|jpeg|png|gif|webp|svg|ico|css|js)$ {
        expires 7d;
        access_log off;
    }
}
```

### 7.8 Apache 配置建议

如果用 Apache：

1. 启用 `mod_rewrite`
2. 站点目录允许 `AllowOverride All`
3. 由于仓库内 `.htaccess` 基本未承载核心逻辑，更多控制建议直接写虚拟主机配置

### 7.9 配置本地域名（本地开发时）

项目中存在多处写死域名，例如：

- `https://example.com/...`
- `https://www.example.com/...`
- 推广短域名

本地开发建议在 hosts 中映射一个测试域名，再把这些硬编码值统一替换为测试域名。

---

## 8. 数据库初始化检查清单

导库后，至少确认下列表/数据是否存在。

### 8.1 内容相关

- `videos`
- `galleries`
- `gallery_images`
- `novel_books`
- `novel_chapters`
- `seo_articles`
- `platform_articles`
- `categories`
- `tags`
- `themes`
- `actresses`

### 8.2 用户与 VIP

- `website_users`
- `favorites`
- `watch_history`
- `reading_history`
- `verification_codes`
- `vip_users`
- `recharge_orders`

### 8.3 广告系统

- `advertisers`
- `ads`
- `ad_materials`
- `ad_clicks`
- `ad_consumption`
- `recharge_logs`

### 8.4 推广与财务

- `promoters`
- `promoter_visits`
- `promo_links`
- `promoter_materials`
- `visit_logs`
- `video_views`
- `fund_logs`
- `withdraw_logs`

### 8.5 系统配置

- `admin_user`
- `site_settings`
- `finance_config`
- `support_tickets`

### 8.6 首次可用性校验

至少执行这些 SQL 检查：

```sql
SELECT COUNT(*) FROM admin_user;
SELECT COUNT(*) FROM videos;
SELECT COUNT(*) FROM categories;
SELECT COUNT(*) FROM site_settings;
SELECT COUNT(*) FROM advertisers;
SELECT COUNT(*) FROM promoters;
```

如果某个表不存在，说明数据库并未完整导入。

---

## 9. 第三方服务配置

### 9.1 邮件（SMTP）

相关文件：

- `config.php`
- `inc/email.php`
- `inc/mail_smtp.php`

你需要准备：

- SMTP 主机
- 发件邮箱
- SMTP 密码/应用专用密码
- 发件名称

如果使用 Gmail：

1. 开启两步验证
2. 生成应用专用密码
3. 将应用专用密码填入 SMTP 配置

### 9.2 短信验证码

相关文件：

- `send_sms_code.php`

当前代码走的是 **短信宝** 风格接口，部署前需要替换为你自己的：

- 短信平台账号
- 接口密码
- 短信签名

### 9.3 Telegram

相关文件：

- `inc/telegram.php`
- `includes/telegram.php`
- `telegram_webhook.php`

需要准备：

- Bot Token
- 管理员 Chat ID
- 频道或群组 ID
- Webhook HTTPS 地址

设置 Webhook 示例：

```bash
curl "https://api.telegram.org/bot<BOT_TOKEN>/setWebhook?url=https://你的域名/telegram_webhook.php"
```

### 9.4 支付接口

相关文件：

- `api/create_vip_order.php`
- `api/vip_notify.php`
- `config.php`

你需要替换：

- `PAY_API_URL`
- `PAY_APP_ID`
- `PAY_APP_KEY`
- `PAY_NOTIFY_URL`
- `PAY_RETURN_URL`

并确保支付平台后台配置的异步回调地址与代码一致。

### 9.5 DeepSeek / AI 配置

相关文件：

- `config.php`
- `admin/ai_novel.php`
- `ai_articles.php`

如果要启用 AI 文章或 AI 小说，需要替换自己的 API Key，并确认服务器可正常访问对应接口。

---

## 10. 定时任务与后台任务

### 10.1 文章定时生成

文件：

- `cron_articles.php`

手动执行：

```bash
php /path/to/your-project/cron_articles.php
```

Crontab 示例（每小时执行一次）：

```cron
0 * * * * /usr/bin/php /path/to/your-project/cron_articles.php >> /path/to/your-project/logs/cron_articles.log 2>&1
```

### 10.2 小说抓取/内容脚本

如果你计划启用：

- `crawl_novel.php`

建议先手动执行，确认：

1. 数据库写入正常
2. 外部接口可访问
3. 目标目录有写权限

再决定是否加入 Crontab。

---

## 11. 首次上线后的初始化建议

### 11.1 创建管理员账号

如果库里没有管理员，你需要手动插入一条 `admin_user`。

密码字段必须是 `password_hash()` 生成后的值，例如可以临时用 PHP 生成：

```bash
php -r "echo password_hash('请替换成后台密码', PASSWORD_DEFAULT), PHP_EOL;"
```

再把结果写入数据库。

### 11.2 初始化系统设置

至少检查这些配置项是否存在于 `site_settings`：

- `telegram_bot_token`
- `telegram_chat_id`
- `telegram_channel`
- `telegram_enabled`
- `telegram_notify_new_video`
- `telegram_notify_new_gallery`
- `telegram_notify_new_novel`
- `ad_click_commission`

### 11.3 初始化广告机器人配置

检查 `finance_config` 中至少有：

- `bot_token`
- `admin_chat_id`

否则 `telegram_webhook.php` 的广告机器人能力无法工作。

---

## 12. 常见访问入口

| 功能 | 地址 |
| --- | --- |
| 前台首页 | `/home.php` |
| 聚合页 | `/index.php` |
| 用户登录 | `/login.php` |
| 用户注册 | `/register.php` |
| VIP 中心 | `/vip.php` |
| 管理后台 | `/admin/login.php` |
| 广告主后台 | `/adv/login.php` |
| 推广员后台 | `/promoter/login.php` |
| Telegram Webhook | `/telegram_webhook.php` |

---

## 13. 常见问题排查

### 13.1 打开页面直接空白

排查顺序：

1. PHP 版本是否过低（建议 8.0+）
2. `config.php` 数据库配置是否正确
3. 是否缺少 `pdo_mysql` / `mysqli`
4. `logs/`、Web 服务器错误日志里是否有报错

### 13.2 登录后又跳回登录页

通常是以下原因：

- Session 没有正常保存
- 域名/协议切换导致 Cookie 不一致
- 后台二次验证未完成
- 对应账号状态不满足条件，例如：
  - 用户被禁用
  - 推广员审核未通过

### 13.3 邮件发不出去

常见原因：

- SMTP 用户名或密码错误
- Gmail 没有用应用专用密码
- 服务器禁用了外连 465/587 端口
- `openssl` 扩展未启用

### 13.4 短信发不出去

常见原因：

- 短信平台账号未开通
- 接口账号密码无效
- 签名未备案
- 服务器无法访问短信平台接口

### 13.5 Telegram 没反应

排查：

1. `curl` 扩展是否启用
2. Webhook 是否设置成功
3. HTTPS 是否可被 Telegram 访问
4. `site_settings` / `finance_config` 里的 token、chat_id 是否正确

### 13.6 Google 验证码总是错误

优先检查服务器时间：

```bash
timedatectl status
```

时间不准时，Authenticator 几乎一定会失败。

---

## 14. 安全与上线建议

当前项目能运行，但正式上线前强烈建议做以下处理：

1. **立即轮换所有现有密钥、密码、Token**
2. **不要把真实配置继续硬编码在仓库里**
3. **上传目录禁止执行 PHP**
4. **关闭目录浏览**
5. **全站强制 HTTPS**
6. **给后台、广告主后台、推广员后台增加 IP 白名单或二次访问控制**
7. **为数据库做最小权限划分**
8. **为 `logs/` 和上传目录设置合适权限**

如果你用 Nginx，可以单独禁止上传目录执行 PHP，例如：

```nginx
location ~* ^/uploads/.*\.php$ {
    deny all;
}
```

---

## 15. 开发与维护建议

### 15.1 建议优先整理的内容

- 将 `config.php` 改为读取环境变量或安全配置文件
- 合并重复的 Telegram 实现
- 统一 PHPMailer 使用方式
- 给数据库补一份结构导出 SQL
- 为定时任务补日志与失败告警
- 将硬编码域名抽到配置项

### 15.2 版本升级时注意

- `sw.js` 会缓存静态资源，前端改动后要注意缓存刷新
- CDN 版 Tailwind / Font Awesome / Chart.js 受外网环境影响
- 若改动了支付签名逻辑，需同步调整回调验证

---

## 16. 最简搭建清单

如果你只想快速把站点跑起来，按这个最小顺序做：

1. 安装 PHP 8.0+、MySQL、Nginx/Apache、Composer
2. `git clone` 项目
3. `composer install`
4. 创建数据库并导入现有 SQL
5. 修改 `config.php` / `config_protected.php`
6. 创建 `uploads/`、`logs/` 并赋权
7. 配置站点根目录到项目根目录
8. 打开 `/admin/login.php` 验证后台可访问
9. 打开 `/home.php` 验证前台可访问
10. 再逐步配置 SMTP、短信、Telegram、支付、Crontab

---

## 17. 当前仓库状态补充说明

基于当前代码可以确认：

- 项目是 **原生 PHP 多入口站点**
- 依赖 **MySQL 数据库现有结构**
- 支持 **管理员 / 广告主 / 推广员 / 普通用户** 四类角色
- 支持 **VIP 订单与回调**
- 支持 **Telegram 机器人**
- 支持 **Google Authenticator**
- 支持 **PWA**
- 根目录已有一个隐藏文档草稿 `.md`，但建议以后以本 `README.md` 作为正式说明入口

如果后续继续维护，最值得优先补齐的是：**数据库 SQL、配置模板、部署脚本、环境变量支持**。
