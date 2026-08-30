<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/config.php';

// 数据目录兜底
if (!file_exists(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$code = $data['code'] ?? '';

if (!$code) {
    echo json_encode(['code' => 400, 'msg' => '未提供临时凭证code']);
    exit;
}

// 密钥从 config.php 注入（已集中管理，不再散落源码）
$appId = WX_APPID;
$appSecret = WX_APPSECRET;

// 字母表：去掉易混淆的 0/O、1/I，共 32 个字符（标准 base32）
$ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

function generateMailboxCode(array $existing) {
    global $ALPHABET;
    $maxIdx = strlen($ALPHABET) - 1;
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $ALPHABET[random_int(0, $maxIdx)];
        }
    } while (in_array($code, $existing, true));
    return $code;
}

function getOrCreateUser($openid) {
    $usersFile = __DIR__ . '/data/users.json';
    $fp = fopen($usersFile . '.lock', 'c');
    if ($fp) flock($fp, LOCK_EX);

    $users = [];
    if (file_exists($usersFile)) {
        $users = json_decode(file_get_contents($usersFile), true) ?: [];
    }

    if (!isset($users[$openid]) || empty($users[$openid]['mailbox_code'])) {
        $existingCodes = [];
        foreach ($users as $u) {
            if (!empty($u['mailbox_code'])) {
                $existingCodes[] = $u['mailbox_code'];
            }
        }
        $users[$openid] = [
            'mailbox_code' => generateMailboxCode($existingCodes),
            'created_at'   => time(),
        ];
        file_put_contents(
            $usersFile,
            json_encode($users, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
    return $users[$openid];
}

// 请求微信官方接口换取 OpenID
$url = "https://api.weixin.qq.com/sns/jscode2session?appid={$appId}&secret={$appSecret}&js_code={$code}&grant_type=authorization_code";

$response = file_get_contents($url);
$result = json_decode($response, true);

if (isset($result['openid'])) {
    $user = getOrCreateUser($result['openid']);
    echo json_encode([
        'code' => 200,
        'msg'  => '登录成功',
        'data' => [
            'openid'       => $result['openid'],
            'mailbox_code' => $user['mailbox_code'],
        ]
    ]);
} else {
    echo json_encode(['code' => 500, 'msg' => '换取身份失败', 'data' => $result]);
}
