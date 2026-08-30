<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// 获取前端传过来的信件 ID
$id = $_GET['id'] ?? '';
$viewerOpenid = $_GET['openid'] ?? '';

if (!$id) {
    echo json_encode(['code' => 400, 'msg' => '缺少信件ID']);
    exit;
}

$dataFile = __DIR__ . '/data/messages.json';
if (!file_exists($dataFile)) {
    echo json_encode(['code' => 404, 'msg' => '信箱尚未建立']);
    exit;
}

$messages = json_decode(file_get_contents($dataFile), true);

if (!isset($messages[$id])) {
    echo json_encode(['code' => 404, 'msg' => '信件不存在或已遗失在风中']);
    exit;
}

$msg = $messages[$id];
$now = time();

// 动态计算剩余秒数
$remaining = $msg['expected_arrival'] - $now;
if ($remaining <= 0) {
    $remaining = 0;
    $msg['status'] = 'DELIVERED'; // 只要时间到了，状态自动变成已送达
}

// 信使 emoji 映射（之前错误地把 carrier_type 字符串塞进 carrier_icon，前端以为是 emoji）
$CARRIER_EMOJI = [
    'pigeon' => '🕊️',
    'falcon' => '🦅',
    'turtle' => '🐢',
    'owl'    => '🦉',
];
$carrierType = $msg['carrier_type'] ?? 'pigeon';
$carrierEmoji = isset($CARRIER_EMOJI[$carrierType]) ? $CARRIER_EMOJI[$carrierType] : '🕊️';

// 查寄件人信箱号（供收件人"回一封信"使用）
$senderMailbox = '';
$usersFile = __DIR__ . '/data/users.json';
if (file_exists($usersFile) && !empty($msg['sender_openid'])) {
    $users = json_decode(file_get_contents($usersFile), true) ?: [];
    if (isset($users[$msg['sender_openid']]['mailbox_code'])) {
        $senderMailbox = $users[$msg['sender_openid']]['mailbox_code'];
    }
}

// 组装返回给前端的数据
$responseData = [
    'status' => $msg['status'],
    'remaining_seconds' => $remaining,
    'carrier_icon' => $carrierEmoji,
    'carrier_type' => $carrierType,
    'distance_km' => $msg['distance_km'] ?? 0,
    'dispatch_time' => $msg['dispatch_time'] ?? 0,
    'expected_arrival' => $msg['expected_arrival'] ?? 0,
    'start_point' => $msg['start_point'] ?? ['name' => '', 'lat' => 0, 'lng' => 0],
    'end_point' => $msg['end_point'] ?? ['name' => '', 'lat' => 0, 'lng' => 0],
    'revive_used' => !empty($msg['revive_used']),
    'is_owner' => $viewerOpenid !== '' && ($msg['sender_openid'] ?? '') === $viewerOpenid,
    'sender_mailbox' => $senderMailbox
];

// 核心社交隐私逻辑：只有状态是“已送达”时，才把真实的信件内容下发给前端
if ($msg['status'] === 'DELIVERED') {
    $responseData['content'] = $msg['content'];
} elseif ($msg['status'] === 'DEAD') {
    $responseData['dead_reason'] = $msg['dead_reason'] ?? '信使在暴风雨中偏离航线，信件永久遗失';
}

echo json_encode(['code' => 200, 'msg' => '获取成功', 'data' => $responseData]);