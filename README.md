# AI 长篇小说写作 SaaS

面向网文作者的邀请制 AI 写作工作台。第一版采用 Laravel + Vue + MySQL + 数据库队列，核心体验是 Codex 式三栏：左侧项目资料和卷/篇/章/节拍，中间正文编辑，右侧 AI 创作任务和候选稿。

## 已实现能力

- 邀请码注册、登录、退出、用户隔离。
- 小说项目、项目设定、人物、世界观、伏笔、时间线、自由笔记。
- 卷 / 篇 / 章 / 节拍结构管理。
- 章节正文、摘要、字数统计。
- 对话 AI：支持连续聊天，并带入当前项目、章节、节拍、人物、伏笔和时间线。
- 工作台动作：AI 可在聊天中自动创建人物/世界观资料、卷篇章节拍、章节正文和候选稿。
- AI 任务：聊天、策划、正文、润色、检查、摘要。
- 候选稿机制：普通聊天只保留对话；策划、正文、润色、检查、摘要会生成候选稿，用户确认后写入正文。
- OpenAI 兼容模型适配层，支持在后台配置五猫中转站 `https://api.wucat.cc/v1`。
- TXT / Markdown 导出。
- 运营后台：邀请码、模型配置、用户/项目/AI 用量、公告、审核记录入口。

## 本地启动

推荐本地直接启动完整链路，避免只启动 Web 导致 AI 任务一直停在数据库队列里：

```powershell
powershell -ExecutionPolicy Bypass -File scripts/start-local.ps1
```

这会同时启动：

- Laravel：`http://127.0.0.1:2026`
- Vite：`http://127.0.0.1:5173`
- 数据库队列 worker：`storage/logs/local-queue-worker.log`
- AI 过期任务兜底：`storage/logs/local-ai-stale.log`

手动启动时也必须至少开两个终端：

```powershell
php artisan serve --host=127.0.0.1 --port=2026
powershell -ExecutionPolicy Bypass -File scripts/queue-worker-loop.ps1
```

如果没有运行 queue worker，AI 请求只会进入 `jobs` 表，不会真正调用模型。

Windows 本地不要长期直接运行 `php artisan queue:work --timeout=240`。部分 PHP CLI 环境会在 worker 空闲 `sleep()` 时触发执行时间限制，导致队列消费者悄悄退出，前台表现为“AI 一直等待队列”。`scripts/queue-worker-loop.ps1` 使用短 worker 循环消费队列，队列空了就退出并自动进入下一轮，更适合本地调试。

```bash
php ../composer.phar install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

默认种子账号：

- 管理员：`admin@example.com`
- 密码：`password`
- 默认邀请码：`WUDI-NEICE`

上线前必须修改默认管理员密码，并删除或停用默认邀请码。

## 宝塔 / 传统 PHP 部署要点

1. PHP 版本使用 8.3+，建议开启 `openssl`、`curl`、`mbstring`、`pdo_mysql`、`fileinfo`、`zip`。
2. 网站运行目录指向 `public`。
3. 复制 `.env.example` 为 `.env`，配置 MySQL 数据库。
4. 执行：

```bash
php composer.phar install --no-dev --optimize-autoloader
npm install
npm run build
php artisan key:generate
php artisan migrate --seed --force
php artisan storage:link
```

5. 队列第一版使用数据库队列。宝塔后台必须用守护进程常驻运行；只配置网站 PHP 进程不够，AI 会一直排队：

```bash
php /www/wwwroot/你的目录/artisan queue:work --queue=default --sleep=2 --tries=1 --timeout=240
```

如果暂时只能使用宝塔计划任务，可每分钟执行一次短 worker，并增加 AI 卡住任务兜底：

```bash
php /www/wwwroot/你的目录/artisan queue:work --queue=default --sleep=2 --tries=1 --timeout=240 --stop-when-empty
php /www/wwwroot/你的目录/artisan ai-jobs:expire-stale --minutes=10
```

6. 后台进入后新增模型配置：

- Base URL：`https://api.wucat.cc/v1`
- API Key：填五猫后台 Key
- Model：填五猫支持的模型 ID
- Purpose：默认填 `general`
- Active：启用

如果本地 Windows 出现 `cURL error 60`，给 `.env` 增加 CA bundle 路径：

```env
AI_HTTP_VERIFY_SSL=true
AI_HTTP_CA_BUNDLE=C:/Users/wudi1/Documents/对话小说/ai-novel-saas/storage/certs/cacert.pem
AI_HTTP_TIMEOUT=180
AI_HTTP_CONNECT_TIMEOUT=15
AI_JOB_STALE_AFTER_MINUTES=10
```

不建议在生产环境关闭 SSL 校验。只有临时排障时才使用：

```env
AI_HTTP_VERIFY_SSL=false
```

## 验收流程

1. 使用管理员登录，生成一个邀请码。
2. 退出后使用邀请码注册作者账号。
3. 创建小说项目，补充创意、风格手册。
4. 添加人物、世界观、伏笔、时间线。
5. 添加卷 / 篇 / 章 / 节拍。
6. 新建章节，在右侧选择 AI 任务生成候选稿。
7. 采纳候选稿，确认正文写入。
8. 导出 TXT 或 Markdown。
9. 后台查看 AI 调用日志、用户、项目和用量。

## 测试

```bash
php artisan test
```

当前测试覆盖：

- 邀请码注册。
- 小说项目、结构化记忆、章节和候选稿采纳。
- 管理员邀请码和模型配置。
- 长篇上下文构建。

## 设计约束

- 第一版不接支付，不做社区，不做多人协作。
- AI Key 只保存在服务端后台配置，前端不暴露。
- 不把整本小说塞进 prompt，优先使用结构化记忆、章节摘要、人物、伏笔和时间线。
- Web 先跑通；exe、APK、iOS 后续通过 Tauri/Electron/Capacitor 评估。
