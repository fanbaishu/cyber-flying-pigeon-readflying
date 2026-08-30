# 参与贡献

感谢你考虑为「赛博飞鸽 · 已读在飞」贡献力量！ 🕊️

## 报告问题

- **Bug**：请使用 Issue 模板「Bug 反馈」，附复现步骤与环境信息。
- **安全漏洞**：**不要**公开提 Issue，请按 [SECURITY.md](./SECURITY.md) 私下联系作者。

## 提交代码

1. Fork 本仓库
2. 从 `main` 切出特性分支：`git checkout -b feat/你的功能`
3. 提交改动：`git commit -m "feat: 简述"`
4. 推送：`git push origin feat/你的功能`
5. 发起 Pull Request，填写模板并关联相关 Issue

## 本地开发

- **前端**：用 [HBuilderX](https://www.dcloud.io/hbuilderx.html) 打开项目，运行/发行到微信小程序。
- **后端**：PHP 环境，复制 `server/config.example.php` 为 `server/config.php` 并填写你的 AppID / AppSecret / 模板 ID；`server/data/` 需可写。

## 提交规范

- 前缀：`feat` / `fix` / `docs` / `style` / `refactor` / `chore`
- 保持提交原子化、描述清晰。

## ⚠️ 敏感文件

**不要**提交 `server/config.php`（含 AppSecret）和 `server/data/`（用户信件）。它们已被 `.gitignore` 排除，但若你强制 `-f` 添加请三思。

## 代码风格

- 前端 Vue 3 `<script setup>`，缩进 2 空格。
- 后端 PHP 沿用现有风格，配置相关函数统一 `rf` 前缀。
