<?php
/**
 * Backend AJAX Handler for Tester App
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/client.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$baseUrl = $_POST['base_url'] ?? $_GET['base_url'] ?? $_SESSION['wa_base_url'] ?? 'https://wa.yodi.my.id';
$apiToken = $_POST['api_token'] ?? $_GET['api_token'] ?? $_SESSION['wa_api_token'] ?? '';

// Simpan config ke session jika ada input baru
if (!empty($_POST['base_url'])) {
    $_SESSION['wa_base_url'] = trim($_POST['base_url']);
}
if (!empty($_POST['api_token'])) {
    $_SESSION['wa_api_token'] = trim($_POST['api_token']);
}

if ($action === 'save_config') {
    echo json_encode([
        'success' => true,
        'message' => 'Konfigurasi API berhasil disimpan.',
        'data' => [
            'base_url' => $_SESSION['wa_base_url'] ?? $baseUrl,
            'has_token' => !empty($_SESSION['wa_api_token']),
        ],
    ]);
    exit;
}

if ($action === 'clear_webhook_logs') {
    $logFile = __DIR__ . '/webhook_logs.json';
    if (file_exists($logFile)) {
        file_put_contents($logFile, json_encode([]));
    }
    echo json_encode(['success' => true, 'message' => 'Log webhook berhasil dibersihkan.']);
    exit;
}

if ($action === 'get_webhook_logs') {
    $logFile = __DIR__ . '/webhook_logs.json';
    $logs = file_exists($logFile) ? json_decode(file_get_contents($logFile), true) : [];
    echo json_encode(['success' => true, 'data' => is_array($logs) ? array_reverse($logs) : []]);
    exit;
}

if (empty($apiToken)) {
    echo json_encode([
        'success' => false,
        'error' => ['code' => 'TOKEN_MISSING', 'message' => 'API Token Device belum diisi. Masukkan token Anda di tab Pengaturan.'],
    ]);
    exit;
}

$client = new WaGatewayClient($baseUrl, $apiToken);

switch ($action) {
    case 'get_device':
        echo json_encode($client->getDevice());
        break;

    case 'send_text':
        $to = trim($_POST['to'] ?? '');
        $text = trim($_POST['text'] ?? '');
        $delay = (int) ($_POST['delay_seconds'] ?? 0);
        $typing = !empty($_POST['typing']);

        if (empty($to) || empty($text)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'INVALID_INPUT', 'message' => 'Nomor tujuan dan isi pesan tidak boleh kosong.'],
            ]);
            break;
        }

        $options = [];
        if ($delay > 0) {
            $options['delay_seconds'] = $delay;
        }
        if ($typing) {
            $options['typing'] = true;
        }

        echo json_encode($client->sendText($to, $text, $options));
        break;

    case 'send_media':
        $to = trim($_POST['to'] ?? '');
        $type = trim($_POST['type'] ?? 'image');
        $caption = trim($_POST['caption'] ?? '');
        $mediaUrl = trim($_POST['media_url'] ?? '');
        $file = $_FILES['file'] ?? null;

        if (empty($to)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'INVALID_INPUT', 'message' => 'Nomor tujuan wajib diisi.'],
            ]);
            break;
        }

        if (empty($mediaUrl) && (empty($file) || empty($file['tmp_name']))) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'INVALID_INPUT', 'message' => 'Wajib menyertakan URL media atau mengunggah berkas lokal.'],
            ]);
            break;
        }

        echo json_encode($client->sendMedia($to, $type, $caption ?: null, $mediaUrl ?: null, $file));
        break;

    case 'check_numbers':
        $rawNumbers = trim($_POST['numbers'] ?? '');
        if (empty($rawNumbers)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'INVALID_INPUT', 'message' => 'Masukkan minimal satu nomor telepon.'],
            ]);
            break;
        }

        $lines = preg_split('/[\r\n,]+/', $rawNumbers);
        $cleanNumbers = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $cleanNumbers[] = $line;
            }
        }

        if (empty($cleanNumbers)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'INVALID_INPUT', 'message' => 'Format nomor tidak valid.'],
            ]);
            break;
        }

        echo json_encode($client->checkNumbers($cleanNumbers));
        break;

    case 'get_messages':
        $status = trim($_POST['status'] ?? '');
        $to = trim($_POST['to'] ?? '');
        echo json_encode($client->getMessages($status ?: null, $to ?: null, 25));
        break;

    case 'get_message_detail':
        $id = trim($_POST['id'] ?? '');
        if (empty($id)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'INVALID_INPUT', 'message' => 'ID pesan wajib diisi.'],
            ]);
            break;
        }
        echo json_encode($client->getMessage($id));
        break;

    default:
        echo json_encode([
            'success' => false,
            'error' => ['code' => 'UNKNOWN_ACTION', 'message' => 'Aksi "' . htmlspecialchars($action) . '" tidak dikenali.'],
        ]);
        break;
}
