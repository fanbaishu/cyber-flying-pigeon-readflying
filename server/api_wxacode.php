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
$data = json_decode($raw, true) ?: [];
$scene = trim($data['scene'] ?? '');
if (!$scene) {
    echo json_encode(['code' => 400, 'msg' => '缺少 scene 参数']);
    exit;
}
// scene 仅允许字母数字（信箱号是 32 字符表内，最安全）
if (!preg_match('/^[A-Za-z0-9]{1,32}$/', $scene)) {
    echo json_encode(['code' => 400, 'msg' => 'scene 仅支持字母数字']);
    exit;
}

// 密钥从 config.php 注入
$appId = WX_APPID;

// ---- access_token：复用 config.php 的共享缓存 ----
$accessToken = rfGetAccessToken();
if (!$accessToken) {
    echo json_encode([
        'code' => 500,
        'msg'  => '获取 access_token 失败（请检查 AppSecret / 服务器网络）',
    ]);
    exit;
}

// ---- 生成小程序码（unlimited）----
$api = "https://api.weixin.qq.com/wxa/getwxacodeunlimit?access_token={$accessToken}";
$post = json_encode([
    'scene'      => $scene,
    'page'       => 'pages/index/index',
    'width'      => 430,
    'auto_color' => false,
    'line_color' => ['r' => 58, 'g' => 123, 'b' => 213],
    'is_hyaline' => true,
    'check_path' => false   // 开发版未发布也可生成（不校验 page 是否存在）
]);

$opts = ['http' => [
    'method'  => 'POST',
    'header'  => "Content-Type: application/json\r\n",
    'content' => $post,
    'timeout' => 15
]];
$ctx = stream_context_create($opts);
$img = @file_get_contents($api, false, $ctx);

// 成功返回 PNG 二进制；失败返回 JSON 错误串
if ($img === false || substr($img, 0, 8) !== "\x89PNG\r\n\x1a\n") {
    $err = $img ? json_decode($img, true) : null;
    echo json_encode([
        'code' => 500,
        'msg'  => '生成小程序码失败（开发版可能需先发布或开启体验版）',
        'data' => $err
    ]);
    exit;
}

echo json_encode([
    'code' => 200,
    'msg'  => 'ok',
    'data' => [
        'scene'          => $scene,
        'qrcode_base64'  => 'data:image/png;base64,' . base64_encode($img)
    ]
]);
