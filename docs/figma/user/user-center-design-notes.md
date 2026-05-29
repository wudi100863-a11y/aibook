# 用户中心 Figma 样板图说明

## 交付目标

本轮只补充 Figma 设计稿资产，不修改 Vue / CSS。由于当前会话没有暴露 Figma MCP 写入工具，设计稿以可导入 Figma 的 SVG 形式落地。

用户中心资产单独放在 `docs/figma/user/`，内部继续区分 Web 和 App。Web 端同时提供合集和单页文件：

- Web 合集：`docs/figma/user/web/ai-novel-user-center-web.svg`
- Web 首页：`docs/figma/user/web/ai-novel-user-center-web-home.svg`
- Web Skill：`docs/figma/user/web/ai-novel-user-center-web-skill.svg`
- Web 商城：`docs/figma/user/web/ai-novel-user-center-web-store.svg`
- Web 公告：`docs/figma/user/web/ai-novel-user-center-web-announcements.svg`
- Web 热门小说：`docs/figma/user/web/ai-novel-user-center-web-hot-novels.svg`
- App：`docs/figma/user/app/ai-novel-user-center-app.svg`

## 页面结构

Web 和 App 各包含 5 个页面：

- `User Center`：显示用户名、头像占位、当前余额，以及 4 个跳转入口。
- `Skill`：以技能库方式展示 AI 写作能力，支持搜索、分类、启用和查看详情。
- `Store`：展示余额、充值入口、套餐卡片、权益说明和订单信息。
- `Announcements`：展示公告列表、公告详情、重要公告和长标题换行状态。
- `Hot Novels`：展示热门榜单、分类标签、作品卡片和封面占位。

本版只包含当前已规划的前台用户功能，不加入额外协作类入口。

## 跳转关系

用户中心首页是入口聚合页：

- 点击 `Skill` 跳转到 `Skill` 页面。
- 点击 `商城页面` 跳转到 `Store`。
- 点击 `公告内容` 跳转到 `Announcements`。
- 点击 `热门小说` 跳转到 `Hot Novels`。

建议事件命名：

- `open-user-center`
- `open-skill`
- `open-store`
- `open-announcements`
- `open-hot-novels`
- `search-skill`
- `filter-skill`
- `enable-skill`
- `open-skill-detail`
- `recharge-balance`
- `buy-package`

## Skill 页面规范

Skill 页面不做“技能进度面板”，而采用类似 Skill 库的卡片结构：

- 顶部：页面标题、搜索框或获取更多 Skill 按钮。
- 左侧或横向分类：全部、写作生成、设定记忆、润色改写、检查摘要。
- Skill 卡片：图标、名称、能力说明、适用场景、启用按钮、详情按钮。
- 详情抽屉：展示输入要求、消耗点数、输出位置和示例结果。

关键规则：

- Skill 只生成候选结果，不直接写入正文。
- 高影响写入仍然进入候选稿确认流程。
- Skill 消耗与余额同步展示，但不在卡片里堆叠过多财务信息。

## 视觉规范

延续现有 Apple-like 浅色设计：

- 背景：`#F7F8FB`
- 面板：半透明白或纯白，轻边框 `#E1E6ED`
- 主强调：`#0A84FF`
- 成功状态：`#30A46C`
- 危险/提醒：浅红背景，不使用大面积高饱和红色
- 圆角：大面板 22px 到 26px，卡片 18px 到 24px，按钮 12px 到 16px

入口项统一为可点击行或卡片：

- 左侧图标或文字图标
- 中间标题和一句说明
- 右侧箭头

长文本处理：

- 用户名过长时允许单行截断或进入第二行。
- 公告长标题使用两行展示。
- 热门小说长标题使用两行展示，不挤压简介。

## Figma 导入建议

导入后建议拆成两个页面组：

- `User / Web`
- `User / App`

Web 合集 SVG 内建议拆分为 5 个画板，也可以直接导入对应单页 SVG：

- `Web / User Center`
- `Web / Skill`
- `Web / Store`
- `Web / Announcements`
- `Web / Hot Novels`

App SVG 内建议拆分为 5 个画板：

- `App / User Center`
- `App / Skill`
- `App / Store`
- `App / Announcements`
- `App / Hot Novels`

## 验收清单

- `docs/figma/user/web/` 与 `docs/figma/user/app/` 均存在。
- Web 合集、Web 单页和 App SVG 均能通过 XML 解析。
- 用户中心首页能一眼看到用户名、余额和 4 个跳转入口。
- 没有未规划页面、入口、套餐权益或事件命名残留。
- Skill 页面呈现为技能库/Skill 卡片结构，而不是进度统计页。
- 不依赖外部图片资源，热门小说封面均为占位设计。
- 不修改现有 `docs/figma/web/` 与 `docs/figma/app/` 资产。
