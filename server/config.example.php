<?php
/**
 * ReadFlying 后端配置（示例模板）
 * ----------------------------------------------------------------------------
 * 部署步骤：
 *   1. 复制本文件为同目录下的 config.php：  cp config.example.php config.php
 *   2. 把下面的占位符替换成你自己的真实值
 *   3. config.php 已被 server/.gitignore 排除，不会提交到公开仓库
 *
 * 注意：本文件只用于"展示需要哪些配置项"，函数实现与正式 config.php 完全一致，
 *       直接 cp 改名即可用，无需改动函数。
 */

if (!defined('WX_APPID')) {
    // ↓↓↓ 替换为你的微信小程序 AppID（公众平台 → 开发管理 → 开发设置）
    define('WX_APPID',     'wxYOUR_APPID_HERE');
    // ↓↓↓ 替换为你的小程序 AppSecret（同上页面，切勿泄露/提交）
    define('WX_APPSECRET', 'YOUR_APPSECRET_HERE');

    // 小程序跳转状态：体验版用 'trial'，正式上线改 'formal'
    define('WX_MINI_STATE', 'trial');

    // 订阅消息模板 ID（公众平台 → 订阅消息 → 我的模板）
    // 申请「回信信件已寄出提醒」「信件已读提醒」两个模板后填入
    define('TPL_SEND',    'YOUR_TPL_SEND_ID_HERE');    // 寄出确认
    define('TPL_DELIVER', 'YOUR_TPL_DELIVER_ID_HERE'); // 送达通知
}

/**
 * 获取 access_token（文件缓存，避免触发微信每日 2000 次上限）
 * @return string
 */
function rfGetAccessToken() {
    $tokenFile = __DIR__ . '/data/access_token.json';
    if (file_exists($tokenFile)) {
        $cached = json_decode(@file_get_contents($tokenFile), true);
        if ($cached && isset($cached['expire']) && $cached['expire'] > time() + 120) {
            return $cached['token'];
        }
    }
    $url = 'https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid='
         . WX_APPID . '&secret=' . WX_APPSECRET;
    $res = @file_get_contents($url);
    $json = $res ? json_decode($res, true) : null;
    if (empty($json['access_token'])) {
        error_log('[ReadFlying] getAccessToken fail: ' . ($json['errmsg'] ?? 'unknown'));
        return '';
    }
    $token = $json['access_token'];
    if (!file_exists(dirname($tokenFile))) {
        mkdir(dirname($tokenFile), 0777, true);
    }
    @file_put_contents($tokenFile, json_encode([
        'token'  => $token,
        'expire' => time() + (int)($json['expires_in'] ?? 7200)
    ]));
    return $token;
}

/**
 * 发送订阅消息（失败静默返回 false，不阻断主流程）
 */
function rfSendSubscribe($tplId, $openid, $dataArr) {
    if (!$openid || $openid === 'anonymous') return false;
    $token = rfGetAccessToken();
    if (!$token) return false;

    $api = 'https://api.weixin.qq.com/cgi-bin/message/subscribe/send?access_token=' . $token;
    $post = json_encode([
        'touser'            => $openid,
        'template_id'       => $tplId,
        'data'              => $dataArr,
        'miniprogram_state' => WX_MINI_STATE,
    ], JSON_UNESCAPED_UNICODE);

    $opts = ['http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => $post,
        'timeout' => 10,
    ]];
    $ctx  = stream_context_create($opts);
    $res  = @file_get_contents($api, false, $ctx);
    $json = $res ? json_decode($res, true) : null;
    if ($json && (int)($json['errcode'] ?? -1) === 0) {
        return true;
    }
    error_log('[ReadFlying] subscribe send fail tpl=' . $tplId
            . ' openid=' . $openid . ' err=' . ($json['errcode'] ?? '?')
            . ' ' . ($json['errmsg'] ?? ''));
    return false;
}

/**
 * 格式化时间（订阅消息字段要求 yyyy-MM-dd HH:mm:ss）
 */
function rfFmt($ts) {
    return date('Y-m-d H:i:s', (int)$ts);
}
