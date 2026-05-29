# Admin 拆分页设计说明

本轮只补充 Figma 设计资产，不修改 Vue / CSS。

## 交付文件

- `docs/figma/web/admin/ai-novel-admin-split-pages.svg`
- `docs/figma/web/admin/admin-split-design-notes.md`

## 拆分页结构

导入 Figma 后建议拆为以下页面或 Frame：

- `Admin / 01 Dashboard`
- `Admin / 02 Users & Projects`
- `Admin / 03 AI Ops`
- `Admin / 04 Skill Review`
- `Admin / 05 Commerce & Quota`
- `Admin / 06 Governance`
- `Admin / 07 Settings & Invitations`

## 设计原则

- 管理后台不再把所有功能集中到一个大页面。
- 保留统一左侧导航和顶部工具栏，降低跨页面学习成本。
- 总览只显示健康度、待处理事项和关键趋势，具体操作进入对应模块。
- 列表页优先使用右侧详情抽屉，避免在表格行内塞过多动作。
- 高影响操作，如提现打款、人工补偿、驳回 Skill、标记订单成功，需要确认弹窗。
- 视觉延续 Web 工作台的浅色 Apple-like 风格，但后台信息密度更高。

## 页面职责

- Dashboard：用户、项目、生成字数、AI 成功率、待处理事项、运营事件。
- Users & Projects：用户搜索、项目状态、额度补偿入口、项目详情抽屉。
- AI Ops：模型配置、队列健康、卡住任务、AI 调用日志。
- Skill Review：Skill 审核、发布状态、价格、分成、审核备注。
- Commerce & Quota：会员套餐、额度包、支付订单、提现、人工补偿。
- Governance：公告发布、项目审计、内容处理记录。
- Settings & Invitations：邀请码、部署安全提示、后台权限检查。

## 与现有代码对应

- `AdminController::dashboard`
- `storeInvitation`
- `storeModelConfig`
- `updateSkill`
- `storeBillingPlan`
- `updateBillingSettings`
- `markOrderPaid`
- `adjustUserQuota`
- `storeAnnouncement`
- `auditProject`
- `updatePayout`

当前 Figma 写入工具未暴露，因此以可导入 Figma 的本地 SVG 作为交付物。
