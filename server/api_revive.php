<?php
// api_revive.php：用户完整观看激励视频广告后，召回失联的信使
// 安全约束：
//   1. 只有 sender_openid == 当前 openid 才能召回（防越权）
//   2. 只有 DEAD 状态可召回
//   3. 每封信只能召回一次（revive_used 标记）
//   4. 召回后按原总时长重新启程
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$raw    = file_get_contents('php://input');
$data   = json_decode($raw, true);
$msgId  = $data['msg_id'] ?? '';
$openid = $data['openid'] ?? '';

if (!$msgId || !$openid) {
    echo json_encode(['code' => 400, 'msg' => '参数缺失']);
    exit;
}

$dataFile = __DIR__ . '/data/messages.json';
if (!file_exists($dataFile)) {
    echo json_encode(['code' => 404, 'msg' => '信件不存在']);
    exit;
}

$messages = json_decode(file_get_contents($dataFile), true);
if (!is_array($messages) || !isset($messages[$msgId])) {
    echo json_encode(['code' => 404, 'msg' => '信件不存在或已遗失在风中']);
    exit;
}

$msg = &$messages[$msgId];

if (($msg['sender_openid'] ?? '') !== $openid) {
    echo json_encode(['code' => 403, 'msg' => '只能召回自己寄出的信使']);
    exit;
}

if (($msg['status'] ?? '') !== 'DEAD') {
    echo json_encode(['code' => 400, 'msg' => '只有失联的信使才能召回']);
    exit;
}

if (!empty($msg['revive_used'])) {
    echo json_encode(['code' => 400, 'msg' => '这封信使已经召回过一次，无法再次召回']);
    exit;
}

// 计算原总耗时，按 now 重新起算（保留原旅程长度）
$originalTotal = (int)($msg['expected_arrival'] ?? $now) - (int)($msg['dispatch_time'] ?? $now);
if ($originalTotal < 60) $originalTotal = 60;

$now = time();
$msg['status']          = 'FLYING';
$msg['dispatch_time']   = $now;
$msg['expected_arrival'] = $now + $originalTotal;
$msg['revive_used']     = true;
$msg['revived_at']      = $now;
unset($msg['dead_reason'], $msg['delivered_at']);

file_put_contents(
    $dataFile,
    json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    LOCK_EX
);

echo json_encode([
    'code' => 200,
    'msg'  => '神秘的力量召回了你的信使',
    'data' => [
        'msg_id'           => $msgId,
        'dispatch_time'    => $msg['dispatch_time'],
        'expected_arrival' => $msg['expected_arrival'],
    ]
]);
