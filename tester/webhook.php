<?php
/**
 * Webhook Receiver Simulation Endpoint
 * Menerima payload webhook dari WA Gateway (pesan masuk & update status pengiriman)
 * dan mencatatnya ke webhook_logs.json sehingga dapat dipantau langsung di UI Tester.
 */
header('Content-Type: application/json; charset=utf-8');

$logFile = __DIR__ . '/webhook_logs.json';
$rawInput = file_get_contents('php://input');
$headers = getallheaders();

$payload = json_decode($rawInput, true);

$entry = [
    'id' => uniqid('wh_', true),
    'received_at' => date('Y-m-d H:i:s'),
    'remote_ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'headers' => [
        'user-agent' => $headers['User-Agent'] ?? ($headers['user-agent'] ?? ''),
        'x-event-type' => $headers['X-Event-Type'] ?? ($headers['x-event-type'] ?? ''),
        'x-signature' => $headers['X-Signature'] ?? ($headers['x-signature'] ?? ''),
    ],
    'payload' => $payload ?: $rawInput,
];

// Baca log lama (simpan maksimal 100 log terbaru)
$logs = file_exists($logFile) ? json_decode(file_get_contents($logFile), true) : [];
if (!is_array($logs)) {
    $logs = [];
}

$logs[] = $entry;
if (count($logs) > 100) {
    $logs = array_slice($logs, -100);
}

file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT));

echo json_encode([
    'success' => true,
    'message' => 'Webhook received and logged successfully.',
    'event_id' => $entry['id'],
]);
