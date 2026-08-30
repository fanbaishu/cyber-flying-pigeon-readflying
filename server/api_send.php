<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';
header('Access-Control-Allow-Origin: *');

// 获取前端发来的 JSON 数据
$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true);

if (!$data) {
    echo json_encode(['code' => 400, 'msg' => '数据异常']);
    exit;
}

$dataFile = __DIR__ . '/data/messages.json';
if (!file_exists(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0777, true);
}

$allMessages = [];
if (file_exists($dataFile)) {
    $allMessages = json_decode(file_get_contents($dataFile), true) ?: [];
}

$msgId = 'msg_' . time() . '_' . rand(1000, 9999);
$distance = floatval($data['distance_km'] ?? 0);
$speed = floatval($data['speed_kmh'] ?? 80);
$hours = $distance > 0 && $speed > 0 ? $distance / $speed : 0;
$remainingSeconds = intval($hours * 3600);

// ⭐ 核心升级：完整接收前端传来的坐标点和收件人信箱
$newMessage = [
    'msg_id'          => $msgId,
    'sender_openid'   => $data['sender_openid'] ?? '',
    'sender'          => $data['sender'] ?? '匿名旅人',
    'receiver_mailbox' => strtoupper(trim($data['receiver_mailbox'] ?? '')),
    'content'         => $data['content'] ?? '',
    'carrier_type'    => $data['carrier_type'] ?? 'pigeon',
    'speed_kmh'       => $speed,
    'distance_km'     => $distance,

    // 把经纬度老老实实存进数据库！
    'start_point'     => $data['start_point'] ?? ['lat' => 0, 'lng' => 0],
    'end_point'       => $data['end_point']   ?? ['lat' => 0, 'lng' => 0],

    'dispatch_time'   => time(),
    'expected_arrival' => time() + $remainingSeconds,
    'status'          => 'FLYING'
];

$allMessages[$msgId] = $newMessage;
file_put_contents($dataFile, json_encode($allMessages, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

// 寄出确认订阅消息（用户在发信时已授权；未授权则微信静默拒绝，不影响发信）
if (function_exists('rfSendSubscribe')) {
    $sName = is_array($newMessage['start_point']) ? ($newMessage['start_point']['name'] ?? '起点') : '起点';
    $eName = is_array($newMessage['end_point'])   ? ($newMessage['end_point']['name']   ?? '目的地') : '目的地';
    rfSendSubscribe(TPL_SEND, $newMessage['sender_openid'], [
        '寄件人'   => ['value' => $newMessage['sender'] ?: '匿名旅人'],
        '寄出时间' => ['value' => rfFmt($newMessage['dispatch_time'])],
        '寄出地'   => ['value' => $sName],
        '寄达地'   => ['value' => $eName],
        '物流单号' => ['value' => $newMessage['receiver_mailbox'] ?: '——'],
    ]);
}

echo json_encode([
    'code' => 200,
    'msg' => '信使启程成功',
    'data' => [
        'msg_id' => $msgId
    ]
]);
?>