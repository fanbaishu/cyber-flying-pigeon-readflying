<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$openid = $_GET['openid'] ?? '';
if (!$openid) {
    echo json_encode(['code' => 400, 'msg' => '缺少身份标识']);
    exit;
}

$dataFile  = __DIR__ . '/data/messages.json';
$usersFile = __DIR__ . '/data/users.json';

// 查我的信箱号
$myMailboxCode = '';
if (file_exists($usersFile)) {
    $users = json_decode(file_get_contents($usersFile), true) ?: [];
    if (isset($users[$openid])) {
        $myMailboxCode = $users[$openid]['mailbox_code'] ?? '';
    }
}

$allMessages = [];
if (file_exists($dataFile)) {
    $allMessages = json_decode(file_get_contents($dataFile), true) ?: [];
}

$CARRIER_NAMES = [
    'pigeon' => '信鸽',
    'falcon' => '游隼',
    'turtle' => '乌龟',
    'owl'    => '猫头鹰',
];

$now       = time();
$myOutbox  = [];
$myInbox   = [];

foreach ($allMessages as $id => $msg) {
    $expected = (int)($msg['expected_arrival'] ?? 0);
    $status   = $msg['status'] ?? 'FLYING';

    // 仅在 FLYING 且时间到时把状态显示为 DELIVERED，不覆盖已经死亡的信件
    if ($status === 'FLYING' && $expected > 0 && $expected <= $now) {
        $status = 'DELIVERED';
    }

    $copy = $msg;
    $copy['status']              = $status;
    $copy['dispatch_time_format'] = date('Y-m-d H:i', (int)($msg['dispatch_time'] ?? 0));
    $copy['carrier_name']        = $CARRIER_NAMES[$msg['carrier_type'] ?? 'pigeon'] ?? '信使';

    // 发件箱：我寄出的信
    if (($msg['sender_openid'] ?? '') === $openid) {
        $myOutbox[] = $copy;
        continue;
    }

    // 收件箱：寄给我的信（大小写不敏感，避免用户小写输入）
    if ($myMailboxCode && strcasecmp((string)($msg['receiver_mailbox'] ?? ''), $myMailboxCode) === 0) {
        // 收件箱不返回 content 与 sender_openid，保护发件人隐私
        unset($copy['content']);
        unset($copy['sender_openid']);
        $myInbox[] = $copy;
    }
}

usort($myOutbox, function($a, $b) { return (int)$b['dispatch_time'] - (int)$a['dispatch_time']; });
usort($myInbox,  function($a, $b) { return (int)$b['dispatch_time'] - (int)$a['dispatch_time']; });

echo json_encode([
    'code' => 200,
    'msg'  => '获取成功',
    'data' => [
        'my_mailbox_code' => $myMailboxCode,
        'outbox'          => $myOutbox,
        'inbox'           => $myInbox,
    ]
]);
