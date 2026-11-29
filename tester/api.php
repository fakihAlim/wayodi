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

    case 'send_broadcast':
        $rawNumbers = trim($_POST['raw_numbers'] ?? '');
        $text = trim($_POST['text'] ?? '');
        $type = trim($_POST['type'] ?? 'text');
        $mediaUrl = trim($_POST['media_url'] ?? '');
        $intervalSec = max(0, (int) ($_POST['delay_seconds'] ?? 3));
        $csvFile = $_FILES['csv_file'] ?? null;

        $recipients = [];
        $seen = [];
        $duplicates = 0;

        // Parse dari CSV jika ada
        if (!empty($csvFile) && !empty($csvFile['tmp_name']) && is_uploaded_file($csvFile['tmp_name'])) {
            $handle = fopen($csvFile['tmp_name'], 'r');
            if ($handle !== false) {
                $isHeader = true;
                while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                    if (count($row) === 1 && str_contains($row[0], ';')) {
                        $row = str_getcsv($row[0], ';');
                    }
                    if (empty($row) || empty(trim($row[0] ?? ''))) {
                        continue;
                    }
                    if ($isHeader) {
                        $isHeader = false;
                        $firstVal = strtolower(trim($row[0]));
                        if (in_array($firstVal, ['phone', 'nomor', 'no_hp', 'telepon', 'whatsapp', 'wa', 'number', 'kontak'], true)) {
                            continue;
                        }
                    }

                    $phone = trim($row[0] ?? '');
                    $name = trim($row[1] ?? 'Pelanggan');
                    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                    if (strlen($cleanPhone) < 7) continue;
                    if (str_starts_with($cleanPhone, '0')) $cleanPhone = '62' . substr($cleanPhone, 1);

                    if (isset($seen[$cleanPhone])) {
                        $duplicates++;
                        continue;
                    }
                    $seen[$cleanPhone] = true;
                    $recipients[] = ['phone' => $cleanPhone, 'name' => $name];
                }
                fclose($handle);
            }
        }

        // Parse dari input teks (pemisah titik koma ;, koma ,, atau enter)
        if (!empty($rawNumbers)) {
            $tokens = preg_split('/[;,\r\n]+/', $rawNumbers);
            if (is_array($tokens)) {
                foreach ($tokens as $token) {
                    $token = trim((string) $token);
                    if ($token === '') continue;

                    $parts = explode('|', $token);
                    if (count($parts) >= 2) {
                        $name = trim($parts[0]);
                        $phone = trim($parts[1]);
                    } else {
                        $name = 'Pelanggan';
                        $phone = $token;
                    }

                    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                    if (strlen($cleanPhone) < 7) continue;
                    if (str_starts_with($cleanPhone, '0')) $cleanPhone = '62' . substr($cleanPhone, 1);

                    if (isset($seen[$cleanPhone])) {
                        $duplicates++;
                        continue;
                    }
                    $seen[$cleanPhone] = true;
                    $recipients[] = ['phone' => $cleanPhone, 'name' => $name];
                }
            }
        }

        if (empty($recipients)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'NO_RECIPIENTS', 'message' => 'Tidak ada nomor tujuan valid yang ditemukan.'],
            ]);
            break;
        }

        if ($type === 'text' && empty($text)) {
            echo json_encode([
                'success' => false,
                'error' => ['code' => 'EMPTY_TEXT', 'message' => 'Isi pesan teks broadcast wajib diisi.'],
            ]);
            break;
        }

        $results = [];
        $successCount = 0;
        $failCount = 0;

        foreach ($recipients as $idx => $r) {
            $personalized = str_replace(
                ['{name}', '{phone}', '{nama}', '{nomor}'],
                [$r['name'], $r['phone'], $r['name'], $r['phone']],
                $text
            );

            $delay = $idx * $intervalSec;
            $options = ['typing' => true];
            if ($delay > 0) {
                $options['delay_seconds'] = $delay;
            }

            if ($type === 'text') {
                $res = $client->sendText($r['phone'], $personalized, $options);
            } else {
                $res = $client->sendMedia($r['phone'], $type, $personalized ?: null, $mediaUrl ?: null, null, $options);
            }

            if (!empty($res['success'])) {
                $successCount++;
                $results[] = [
                    'phone' => $r['phone'],
                    'name' => $r['name'],
                    'status' => 'queued',
                    'message_id' => $res['data']['id'] ?? null,
                    'delay_seconds' => $delay,
                ];
            } else {
                $failCount++;
                $results[] = [
                    'phone' => $r['phone'],
                    'name' => $r['name'],
                    'status' => 'failed',
                    'error' => $res['error']['message'] ?? 'Error API',
                ];
            }
        }

        echo json_encode([
            'success' => true,
            'summary' => [
                'total_detected' => count($recipients),
                'duplicates_removed' => $duplicates,
                'queued_successfully' => $successCount,
                'failed' => $failCount,
                'interval_seconds' => $intervalSec,
            ],
            'data' => $results,
        ]);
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
