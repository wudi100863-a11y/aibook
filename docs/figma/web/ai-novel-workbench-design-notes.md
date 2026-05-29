# AI 小说工作台 Figma 重设计说明

## 交付目标

本轮只交付 Figma 设计稿资产，不修改 Vue 应用代码。由于当前会话没有暴露 Figma MCP 写入工具，设计稿以可导入 Figma 的 SVG 形式落地。

视觉方向为 Apple-like 极简工作台：近白暖灰背景、半透明白面板、轻描边、轻阴影、蓝色主强调、气泡式 AI 对话。

## 画板与组件区

主工作台画板建议导入为 `1440 × 1024` 桌面端界面。界面拆成 6 个组件区：

- `Topbar`：项目身份、当前章节、模式切换、AI 状态、后台入口、用户入口。
- `Knowledge Sidebar`：项目资料库、搜索、全书进度、资料分组、当前章节相关资料。
- `AI Chat`：主 AI 对话区，使用用户气泡、AI 气泡、上下文提示、生成中状态和任务模式。
- `Chapter Inspector`：轻量右侧检查区，显示章节切换、字数、摘要、上下文状态。
- `Candidate Panel`：候选稿确认区，候选内容必须经追加、替换或丢弃后才影响正文。
- `Chapter Editor`：写作模式下的独立正文编辑区，不强行塞进 `Chapter Inspector`。

## 视觉 Token

- `Background`: `#F7F8FB`
- `Surface`: `#FFFFFF`
- `Panel`: `rgba(255,255,255,0.86)`
- `Subtle`: `#F3F5F8`
- `Text`: `#171A1F`
- `Text Muted`: `#747B86`
- `Border`: `#E1E6ED`
- `Accent`: `#0A84FF`
- `Accent Soft`: `#E7F1FF`
- `Success`: `#30A46C`
- `Danger`: `#D84A4A`

圆角建议：

- 应用外框：22px
- 大面板：18px
- 卡片/按钮/输入框：12px 到 16px
- 气泡：22px 到 24px
- 状态胶囊：999px

## 组件规范

按钮：

- 主按钮使用 `Accent` 实心，例如“追加正文”“发送”。
- 次按钮使用白底描边，例如“替换正文”“取消”。
- 危险按钮使用浅红背景和红色文字，例如“丢弃”“确认替换”。
- 图标按钮统一 32px 到 44px 方形圆角，避免文字按钮堆叠。

表单：

- 搜索框、输入框、选择器和文本域统一白底、浅边框、14px 左右圆角。
- `Knowledge Sidebar` 的新增资料、项目设置、切换项目使用右侧抽屉。

弹窗：

- 高影响动作，例如“替换正文”“丢弃候选稿”，必须使用确认弹窗。
- 弹窗采用轻遮罩、白色卡片、明确主次操作，不使用重色背景。

气泡：

- 用户气泡：蓝色实心，右对齐。
- AI 气泡：白底描边，左对齐。
- 系统/上下文提示：浅蓝底胶囊或浅色条。
- 生成中状态：白底气泡 + 三点进度。

## 补充状态与交互

空状态：

- 未创建项目：展示“创建第一个项目”，不要展示空资料分组。
- 未选择章节：展示“新建章节”和“让 AI 生成”两个入口。
- 无候选稿：展示解释性引导，说明 AI 进入“正文”或“润色”任务后会生成候选稿。

响应式：

- 桌面 `1440px+`：保留三栏，`Knowledge Sidebar`、`AI Chat / Chapter Editor`、`Chapter Inspector + Candidate Panel` 同屏。
- 平板 `768px-1199px`：资料库变为左侧抽屉，主区和右侧检查/候选区双栏。
- 手机 `390px`：使用独立移动端设计稿，单屏只显示一个主任务。
- 移动端 `Chapter Inspector` 降级为章节顶部信息卡。

手机版底部 Tab Bar：

- 固定 4 个 Tab：`资料`、`AI`、`正文`、`候选`。
- 每个 Tab 使用图标 + 文字：资料为书库图标，AI 为星光气泡，正文为文档笔记，候选为收件箱。
- 图标采用玻璃质感小卡：柔和渐变、白色高光、轻阴影；当前 Tab 使用彩色图标，未选中 Tab 使用低对比线性图标。
- `资料` 承担桌面侧栏能力：项目进度、搜索、资料分组、当前章相关。
- `AI` 显示上下文提示、聊天气泡、生成中状态和输入框。
- `正文` 专注章节选择、正文编辑、保存和导出。
- `候选` 专注候选稿预览、追加、替换、丢弃。
- `替换` 和 `丢弃` 在移动端同样需要确认弹窗。

交互标注：

- `Topbar` 事件：`switch-mode`、`toggle-admin`、`logout`。
- `Knowledge Sidebar` 事件：`create-project`、`save-project`、`add-world-item`、`select-project`。
- `AI Chat` 事件：`run-ai`、`set-task-type`、`fill-starter-prompt`。
- `Chapter Inspector / Editor` 事件：`select-chapter`、`add-chapter`、`save-chapter`。
- `Candidate Panel` 事件：`accept-candidate`、`discard-candidate`。
- 高影响动作必须确认：替换正文、丢弃候选稿、退出未保存抽屉。

## 管理员后台

管理员后台保持同一套 Apple-like 设计语言，但信息密度更高，避免变成深色监控面板。本轮已将后台从单页大杂烩拆成独立页面。

覆盖现有功能：

- 总览统计：用户、项目、Skill、生成字数、待提现、卡住任务、AI 成功率。
- 用户与项目：用户列表、项目详情、当前字数、额度补偿入口。
- 邀请码：输入标签、生成邀请码、查看可用/已用状态。
- 模型配置：名称、模型 ID、Base URL、用途、API Key、新增配置。
- AI 运维：模型配置、队列健康、卡住任务、AI 调用日志、失败原因。
- Skill 审核：审核状态、发布状态、价格、分成、官方推荐、审核备注。
- 商业化与额度：会员套餐、额度包、支付订单、提现申请、人工补偿。
- 内容治理：公告发布、项目审计、内容处理记录。

后台交互建议：

- 刷新使用低噪声次按钮。
- 新增模型配置成功后清空 API Key 和模型 ID。
- 失败日志使用浅红行，不用大面积警示色。
- API Key 文案必须强调只保存到服务端。
- 高影响动作必须确认：提现打款、人工补偿、驳回 Skill、标记订单成功。
- 列表页使用右侧详情抽屉，避免所有动作挤在表格行内。

## 交付文件

Web 端资产统一放在 `docs/figma/web/`：

- 官方首页：`docs/figma/web/ai-novel-official-homepage.svg`
- 主工作台：`docs/figma/web/ai-novel-workbench-figma-template.svg`
- 组件与设计系统：`docs/figma/web/ai-novel-workbench-design-system.svg`
- 空状态、响应式草图、交互标注：`docs/figma/web/ai-novel-workbench-supplement.svg`
- 登录、邀请码与首次项目向导：`docs/figma/web/ai-novel-web-auth-onboarding.svg`
- 右侧抽屉、确认弹窗与全局反馈：`docs/figma/web/ai-novel-web-drawers-feedback.svg`
- 管理员后台索引：`docs/figma/web/ai-novel-admin-dashboard-figma.svg`
- 管理员后台拆分页：`docs/figma/web/admin/ai-novel-admin-split-pages.svg`
- 管理员后台拆分说明：`docs/figma/web/admin/admin-split-design-notes.md`
- 本说明文档：`docs/figma/web/ai-novel-workbench-design-notes.md`

App 端资产统一放在 `docs/figma/app/`：

- 手机版工作台：`docs/figma/app/ai-novel-mobile-app-figma.svg`
- 手机版 Tab 图标资产：`docs/figma/app/ai-novel-mobile-tab-icons.svg`

导入 Figma 后建议分为：

- `Web / Official Homepage`
- `Workbench / Desktop`
- `Design System / Components`
- `Workbench / States + Responsive + Notes`
- `Web / Auth + Onboarding`
- `Web / Drawers + Feedback`
- `Mobile / App`
- `Mobile / Tab Icons`
- `Admin / 01 Dashboard`
- `Admin / 02 Users & Projects`
- `Admin / 03 AI Ops`
- `Admin / 04 Skill Review`
- `Admin / 05 Commerce & Quota`
- `Admin / 06 Governance`
- `Admin / 07 Settings & Invitations`
