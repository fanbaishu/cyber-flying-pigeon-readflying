<?php
// cron.php：每分钟检查信件到达状态与信使失联概率
// 建议宝塔计划任务：每分钟执行一次：curl http://localhost/api_cron.php 或直接访问本文件
require_once __DIR__ . '/config.php';

$dataFile = __DIR__ . '/data/messages.json';
if (!file_exists($dataFile)) exit;

$messages = json_decode(file_get_contents($dataFile), true);
if (!is_array($messages)) exit;

$now     = time();
$changed = false;

// 失联概率表（基于 10000 的基数，越大越危险）
// 设计意图：游隼最快但易迷路，乌龟最慢但必达，让用户做"速度 vs 安全感"的取舍
$RATE_TABLE = [
    'falcon' => 200,   // 2.0%  游隼高速俯冲撞气流易失联（原调试值 10000 已恢复）
    'pigeon' => 50,    // 0.5%  老练信鸽偶遇极端天气
    'owl'    => 80,    // 0.8%  夜行被猛禽惊散
    'turtle' => 0,     // 必达   慢但稳，绝对不丢
];

$REASON_TABLE = [
    'falcon' => '游隼俯冲时撞入紊乱气流，消失在云层之上',
    'pigeon' => '信鸽遭遇暴风偏离航向，遗失在风暴中',
    'owl'    => '猫头鹰被夜行的猛禽惊散，信件散落林间',
];

foreach ($messages as $id => &$msg) {
    if (($msg['status'] ?? '') === 'FLYING' && $now >= (int)$msg['expected_arrival']) {
        $carrier = $msg['carrier_type'] ?? 'pigeon';
        $rate    = $RATE_TABLE[$carrier] ?? 50;

        if ($rate > 0 && mt_rand(1, 10000) <= $rate) {
            $msg['status']      = 'DEAD';
            $msg['dead_reason'] = $REASON_TABLE[$carrier] ?? '信使在暴风雨中偏离航线，信件永久遗失';
        } else {
            $msg['status']       = 'DELIVERED';
            $msg['delivered_at'] = $now;

            // 送达通知订阅消息（用户发信时已授权；授权 7 天内有效）
            if (function_exists('rfSendSubscribe')) {
                $sName = is_array($msg['start_point'] ?? null) ? ($msg['start_point']['name'] ?? '起点') : '起点';
                $eName = is_array($msg['end_point']   ?? null) ? ($msg['end_point']['name']   ?? '目的地') : '目的地';
                rfSendSubscribe(TPL_DELIVER, $msg['sender_openid'] ?? '', [
                    '阅读时间' => ['value' => rfFmt($now)],
                    '发送时间' => ['value' => rfFmt($msg['dispatch_time'] ?? $now)],
                ]);
            }
        }
        $changed = true;
    }
}

if ($changed) {
    file_put_contents(
        $dataFile,
        json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
}
