# 赛博飞鸽 · 已读在飞（ReadFlying）

> 一个基于「信使动物」的慢递信件微信小程序。写一封信寄给远方的朋友，选择信鸽 / 游隼 / 猫头鹰 / 乌龟作为信使，按其真实速度飞行，体验「跨越城市、慢慢抵达」的浪漫。

- 🕊️ **信鸽**：隐喻的信使，0.5% 迷路率
- 🦅 **游隼**：最快的信使，2% 迷路率（迷路可看广告召回）
- 🦉 **猫头鹰**：夜行的信使，0.8% 迷路率
- 🐢 **乌龟**：最慢但必达的信使

## 📸 截图预览

### 直接体验

> 微信扫一扫，即刻体验「已读在飞」小程序：

![小程序码](./docs/screenshots/01-miniprogram-qrcode.jpg)

### 主要页面

| 信使图鉴 | 发件箱 | 收件箱 |
| :---: | :---: | :---: |
| ![](./docs/screenshots/02-codex.png) | ![](./docs/screenshots/03-outbox.png) | ![](./docs/screenshots/04-inbox.png) |
| 四只信使等待寄出解锁 | 寄出的信 + 送达 / 失联状态 | 空收件箱提示寄信给朋友 |

| 分享信箱号 | 写信页 | 选择护送信使 |
| :---: | :---: | :---: |
| ![](./docs/screenshots/05-share-poster.png) | ![](./docs/screenshots/06-write-letter.png) | ![](./docs/screenshots/08-choose-messenger.png) |
| 一键生成专属分享海报 | 规划航线 + 写正文 + 6 位信箱号 | iPhone 预览的护送信使选择 |

### 飞行状态

| 乌龟飞行中 | 信鸽飞行中 |
| :---: | :---: |
| ![](./docs/screenshots/07-flying-pigeon.png) | ![](./docs/screenshots/09-flying-turtle.png) |
| 倒计时 `HH:MM:SS` 实时更新 | 慢速但必达的飞行体验 |

## 技术栈

| 层 | 技术 |
|---|---|
| 前端 | uni-app (Vue 3) + HBuilderX 编译到微信小程序 |
| 后端 | 纯 PHP，JSON 文件存储（`data/*.json`，无数据库） |
| 推送 | 微信订阅消息（寄出确认 / 送达通知） |
| 广告 | 微信激励视频（信使迷路后看广告召回） |

## 目录结构

```
ReadFlying/
├── pages/              # 前端页面（index 发信 / status 状态 / mailbox 信箱 / codex 图鉴）
├── utils/              # 城市数据、距离/时长计算、信使图鉴
├── static/             # 地图标记等图片资源
├── docs/screenshots/   # README 引用到的产品截图
├── server/             # 后端 PHP（见下）
├── manifest.json       # uni-app 配置（含 AppID）
└── ...
```

```
server/
├── api_login.php       # 登录 / 生成 6 位信箱号
├── api_send.php        # 发信 + 推送寄出确认
├── api_get.php         # 查询信件实时状态
├── api_revive.php      # 看广告召回迷路信使
├── api_mailbox.php     # 收件箱 / 发件箱
├── api_wxacode.php     # 生成分享海报小程序码
├── cron.php            # 每分钟计划任务：判定到达 / 迷路 / 送达 + 推送
├── config.php          # ⚠️ 敏感配置（AppSecret 等），勿提交
├── config.example.php  # 配置模板，复制为 config.php 后填写
└── data/               # ⚠️ 运行时数据（用户信件 / openid），勿提交
```

## 部署

### 1. 后端（PHP 环境）

```bash
# 上传 server/ 下除 config.php / data/ 外的所有文件到网站根
# 复制配置模板并填写
cp server/config.example.php server/config.php
# 编辑 config.php 填入你的 AppID / AppSecret / 模板 ID

# 创建数据目录并赋予 web 进程写权限（www 用户）
mkdir server/data && chmod 755 server/data
```

宝塔「计划任务」添加每分钟执行的 Shell，访问 `cron.php`：
```bash
curl -s https://你的域名/cron.php > /dev/null
```

### 2. 前端（uni-app）

- HBuilderX 打开项目 → 运行 / 发行到微信小程序
- `manifest.json` 里的 `mp-weixin.appid` 改成你自己的
- 微信公众平台 → 开发设置 → 服务器域名 → request 合法域名添加你的后端域名（必须 https）

### 3. 订阅消息（可选）

公众平台 → 订阅消息 → 公共模板库申请：
- 「回信信件已寄出提醒」
- 「信件已读提醒」
取得模板 ID 后填入 `config.php` 的 `TPL_SEND` / `TPL_DELIVER`。

## ⚠️ 开源须知

- **不要提交 `server/config.php`**（含 AppSecret）和 `server/data/`（用户隐私数据）——二者已被 `.gitignore` 排除。
- 克隆本项目后需自行准备微信小程序 AppID 与后端域名，默认指向本项目作者的演示服务器 `ydzf.fbswlkj.com`，自行部署请替换 `pages/` 与 `utils/` 中的域名。
- `manifest.json` 中的 AppID 为作者所有，请替换为你自己的。

## 🤝 二次开发提示 & 联系作者

**广告位替换（重要）**：本项目激励视频广告位 `adunit-fabe79a524528e60` 绑定**原作者本人**的微信流量主账号，fork 自用时请在 `pages/status/status.vue` 中的 `AD_UNIT_ID` 常量替换为**你自己的**微信流量主广告位，否则广告将无法展示、也不会产生你的收益。广告收益与作者无关，互不干涉。

**后端密钥**：请复制 `server/config.example.php` 为 `server/config.php` 并填入你自己的 AppID / AppSecret / 订阅消息模板 ID。

**联系作者**：
- 🐦 Twitter / X：[@klkwruirui](https://x.com/klkwruirui)
- 💬 微信：fbs0709

欢迎 fork、提 issue、提交 PR，一起把这只赛博飞鸽养得更可爱。

## 🙏 灵感来源

本项目灵感来自一个海外的「赛博飞鸽 / 慢递信件」类项目。该原项目并未开源，作者出于喜爱，基于自己的理解与审美**独立手写实现了这份开源版本**，并在其上做了本土化与功能扩展（中文信箱号 + 微信生态 + 订阅消息 + 激励视频广告）。

若本项目无意中涉及原作的权益，请联系作者处理。

## 📚 项目文档

- [参与贡献](./CONTRIBUTING.md)
- [贡献者公约](./CODE_OF_CONDUCT.md)
- [安全政策](./SECURITY.md)
- [更新日志](./CHANGELOG.md)

## License

[MIT](./LICENSE)
