# 安全政策

## 支持的版本

| 版本 | 支持情况 |
| --- | --- |
| 1.0.x | ✅ 当前维护 |

## 报告漏洞

**请勿通过公开 Issue 报告安全漏洞。**

请通过以下方式私下联系作者：

- 💬 微信：fbs0709
- 🐦 Twitter / X：[@klkwruirui](https://x.com/klkwruirui)

作者会在 72 小时内回复，并协商修复与披露时间。

## ⚠️ 敏感配置提醒

- 后端 `server/config.php` 含有 `AppSecret` 等密钥，**切勿提交、切勿泄露**。
- 本项目已通过 `.gitignore` 排除 `server/config.php` 与 `server/data/`。
- 若你 fork 后自行部署，请使用**自己的** AppID / AppSecret，不要复用作者的演示密钥。
- 激励视频广告位 `adunit-fabe79a524528e60` 绑定作者本人的微信流量主账号，fork 自用时请替换为**你自己的**广告位，否则广告将无法展示、也不会产生你的收益。
