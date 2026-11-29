<?php
/**
 * WaGatewayClient - Native PHP Helper Library for WA Gateway REST API v1
 * Bebas dependensi eksternal, hanya membutuhkan ekstensi cURL bawaan PHP.
 */
class WaGatewayClient
{
    private string $baseUrl;
    private string $apiToken;
    private int $timeout;

    public function __construct(string $baseUrl, string $apiToken, int $timeout = 30)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiToken = trim($apiToken);
        $this->timeout = $timeout;
    }

    /**
     * Cek informasi dan status perangkat WhatsApp
     */
    public function getDevice(): array
    {
        return $this->request('GET', '/api/v1/device');
    }

    /**
     * Kirim pesan teks
     */
    public function sendText(string $to, string $text, array $options = []): array
    {
        $payload = [
            'to' => $to,
            'type' => 'text',
            'text' => $text,
        ];

        if (!empty($options)) {
            $payload['options'] = $options;
        }

        return $this->request('POST', '/api/v1/messages', $payload);
    }

    /**
     * Kirim media (URL atau File Upload lokal)
     */
    public function sendMedia(string $to, string $type = 'image', ?string $caption = null, ?string $mediaUrl = null, ?array $uploadedFile = null, array $options = []): array
    {
        $payload = [
            'to' => $to,
            'type' => $type,
            'text' => $caption,
        ];

        if (!empty($mediaUrl)) {
            $payload['media_url'] = $mediaUrl;
        }

        if (!empty($options)) {
            $payload['options'] = $options;
        }

        // Jika mengirim file upload lokal dari form HTML
        if (!empty($uploadedFile) && isset($uploadedFile['tmp_name']) && is_uploaded_file($uploadedFile['tmp_name'])) {
            return $this->requestMultipart('/api/v1/messages', $payload, $uploadedFile);
        }

        return $this->request('POST', '/api/v1/messages', $payload);
    }

    /**
     * Cek apakah satu atau beberapa nomor terdaftar di WhatsApp
     */
    public function checkNumbers(array $numbers): array
    {
        return $this->request('POST', '/api/v1/numbers/check', [
            'numbers' => array_values($numbers),
        ]);
    }

    /**
     * Ambil riwayat pesan terkirim/masuk
     */
    public function getMessages(?string $status = null, ?string $to = null, int $perPage = 20): array
    {
        $params = ['per_page' => $perPage];
        if (!empty($status)) {
            $params['status'] = $status;
        }
        if (!empty($to)) {
            $params['to'] = $to;
        }

        $query = http_build_query($params);
        return $this->request('GET', '/api/v1/messages?' . $query);
    }

    /**
     * Cek detail status satu pesan spesifik
     */
    public function getMessage(string $id): array
    {
        return $this->request('GET', '/api/v1/messages/' . urlencode($id));
    }

    /**
     * Helper request JSON standard
     */
    private function request(string $method, string $path, array $data = []): array
    {
        $url = $this->baseUrl . $path;
        $ch = curl_init($url);

        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Accept: application/json',
            'User-Agent: WaGateway-Tester/1.0',
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'http_code' => 0,
                'error' => ['code' => 'CURL_ERROR', 'message' => $error],
            ];
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'http_code' => $httpCode,
                'raw_response' => $response,
                'error' => ['code' => 'INVALID_JSON', 'message' => 'Respon server bukan format JSON valid.'],
            ];
        }

        $decoded['http_code'] = $httpCode;
        return $decoded;
    }

    /**
     * Helper request multipart/form-data untuk file binary
     */
    private function requestMultipart(string $path, array $data, array $file): array
    {
        $url = $this->baseUrl . $path;
        $ch = curl_init($url);

        $postFields = [];
        foreach ($data as $key => $val) {
            if (is_array($val)) {
                foreach ($val as $subKey => $subVal) {
                    $postFields["{$key}[{$subKey}]"] = $subVal;
                }
            } else {
                $postFields[$key] = $val;
            }
        }

        $cfile = new CURLFile(
            $file['tmp_name'],
            $file['type'] ?: 'application/octet-stream',
            $file['name']
        );
        $postFields['file'] = $cfile;
        $postFields['filename'] = $file['name'];

        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Accept: application/json',
            'User-Agent: WaGateway-Tester/1.0',
        ];

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'http_code' => 0,
                'error' => ['code' => 'CURL_ERROR', 'message' => $error],
            ];
        }

        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'http_code' => $httpCode,
                'raw_response' => $response,
                'error' => ['code' => 'INVALID_JSON', 'message' => 'Respon server bukan format JSON.'],
            ];
        }

        $decoded['http_code'] = $httpCode;
        return $decoded;
    }
}
