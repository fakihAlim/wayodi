# Panduan Integrasi & Deployment ke Server Ubuntu 24.04 (CloudPanel)

Panduan ini disusun khusus mengikuti spesifikasi server Anda (**Ubuntu 24.04 LTS, 8 GB RAM, 4 vCPU, 100 GB SSD, CloudPanel + Nginx + MariaDB + Redis**) agar instalasi berjalan ringan dan **100% aman berdampingan dengan website lain** yang sudah berjalan di CloudPanel.

---

## Tahap 1: Buat Site & Database di Dashboard CloudPanel

1. **Buat Site Baru di CloudPanel:**
   - Masuk ke CloudPanel → klik **+ Add Site** → pilih **Create a PHP Site**.
   - **Application:** pilih *Laravel 11 / 12* (kompatibel penuh dengan Laravel 13).
   - **Domain Name:** masukkan domain/subdomain Anda, misal `wa.domainanda.com`.
   - **Site User:** misal `wagateway` (catat nama user ini).
   - **PHP Version:** pilih **8.3** (atau **8.4**).
   - Klik **Create**.

2. **Ubah Root Directory ke `apps/web/public`:**
   - Buka menu site `wa.domainanda.com` di CloudPanel → tab **Settings** (atau **Vhost**).
   - Ubah **Root Directory** menjadi:
     ```text
     /home/wagateway/htdocs/wa.domainanda.com/apps/web/public
     ```
   - Klik **Save** (dengan struktur ini, saat nanti update fitur SaaS Fase 2 cukup `git pull` dari satu repositori utuh).

3. **Aktifkan SSL Gratis (HTTPS):**
   - Pastikan DNS `A Record` subdomain `wa.domainanda.com` sudah mengarah ke IP VPS Anda.
   - Buka tab **SSL/TLS** → **Actions** → **New Let's Encrypt Certificate** → **Create and Install**.

4. **Buat Database MariaDB:**
   - Buka tab **Databases** → klik **Add Database**.
   - Contoh:
     - **Database Name:** `wagateway_db`
     - **Database User Name:** `wagateway_user`
     - **Database User Password:** *(buat password kuat)*

---

## Tahap 2: Upload Kode & Pasang Go WhatsApp Engine (`wa-engine`)

Masuk ke SSH server Anda, lalu unggah/clone proyek ke folder site CloudPanel:

```bash
# 1. Masuk sebagai user site CloudPanel untuk menaruh kode proyek
sudo su - wagateway
cd /home/wagateway/htdocs/wa.domainanda.com
rm -rf *

# Clone dari Git Anda (atau upload zip proyek webapi ke folder ini)
# git clone <URL_REPO_ANDA> .
exit
```

Selanjutnya, jalankan **skrip kompilasi & instalasi otomatis Go WhatsApp Engine** sebagai `root` (skrip ini otomatis memasang Go jika belum ada, mengompilasi `whatsmeow` *pure-Go* tanpa membebani sistem, membatasi RAM `MemoryMax=1536M`, dan menyalakan `wa-engine.service` di `127.0.0.1:8081`):

```bash
sudo bash /home/wagateway/htdocs/wa.domainanda.com/deploy/scripts/install-wa-engine.sh
```

Setelah skrip selesai, catat nilai `WA_INTERNAL_SECRET` dari file `/opt/wa-engine/.env`:

```bash
sudo cat /opt/wa-engine/.env
```

Sesuaikan baris `WA_LARAVEL_CALLBACK_URL` di `/opt/wa-engine/.env` dengan domain asli Anda:

```ini
WA_NODE_ID=local-node-1
WA_LISTEN_ADDR=127.0.0.1:8081
WA_INTERNAL_SECRET=salin_secret_panjang_ini_ke_env_laravel
WA_SESSIONS_DIR=/var/lib/wa-engine/sessions
WA_LARAVEL_CALLBACK_URL=https://wa.domainanda.com/api/internal/wa-events
WA_LOG_LEVEL=INFO
WA_MAX_MEDIA_MB=16
```

Restart `wa-engine` setelah mengedit URL callback:

```bash
sudo systemctl restart wa-engine
```

---

## Tahap 3: Konfigurasi Laravel 13 + Filament v5

Jalankan perintah berikut sebagai Site User (`wagateway`) agar izin kepemilikan file sesuai aturan CloudPanel:

```bash
sudo su - wagateway
cd /home/wagateway/htdocs/wa.domainanda.com/apps/web

cp .env.example .env
nano .env
```

Sesuaikan bagian penting berikut di `.env`:

```ini
APP_NAME="WA Gateway"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://wa.domainanda.com

# MariaDB CloudPanel
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wagateway_db
DB_USERNAME=wagateway_user
DB_PASSWORD=password_db_anda

# Gunakan index Redis terpisah (mis. 3 & 4) agar tidak bentrok dengan web lain di CloudPanel
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=3
REDIS_CACHE_DB=4

# Konfigurasi WA Gateway & Akun Login Pertama Anda
SAAS_REGISTRATION_ENABLED=false
WA_DEFAULT_COUNTRY_CODE=62
WA_MEDIA_RETENTION_DAYS=7
WA_NODE_ID=local-node-1
WA_ENGINE_URL=http://127.0.0.1:8081
WA_INTERNAL_SECRET=isi_sama_persis_dengan_secret_di_opt_wa_engine_env

WA_OWNER_NAME="Nama Anda"
WA_OWNER_EMAIL="emailanda@domain.com"
WA_OWNER_PASSWORD="PasswordKuatAnda123!"
```

Jalankan instalasi paket produksi, migrasi database, *seeding* akun pemilik, dan optimasi cache Laravel 13 + Filament v5:

```bash
php8.3 /usr/local/bin/composer install --no-dev --optimize-autoloader
php8.3 artisan key:generate --force
php8.3 artisan migrate --seed --force
php8.3 artisan storage:link
php8.3 artisan filament:optimize
php8.3 artisan optimize
exit
```

---

## Tahap 4: Aktifkan Queue Worker (Supervisor) & Cronjob CloudPanel

Agar antrean pesan anti-ban (`wa-outbound`) dan pengiriman *webhook* (`webhooks`) berjalan otomatis 24 jam di latar belakang:

1. **Pasang Supervisor (sebagai `root`):**
   ```bash
   sudo apt update && sudo apt install -y supervisor
   sudo cp /home/wagateway/htdocs/wa.domainanda.com/deploy/supervisor/wagateway-worker.conf /etc/supervisor/conf.d/wagateway-worker.conf
   sudo nano /etc/supervisor/conf.d/wagateway-worker.conf
   ```
   Ganti `<CLOUDPANEL_SITE_USER>` menjadi `wagateway` dan `<DOMAIN_FOLDER>` menjadi `wa.domainanda.com/apps/web`, lalu aktifkan:
   ```bash
   sudo supervisorctl reread
   sudo supervisorctl update
   sudo supervisorctl status
   ```

2. **Tambahkan Penjadwalan (Cron Job) di CloudPanel:**
   - Buka site Anda di CloudPanel → tab **Cron Jobs** → **Add Cron Job**:
     - **Template:** Every Minute (`* * * * *`)
     - **Command:**
       ```bash
       /usr/bin/php8.3 /home/wagateway/htdocs/wa.domainanda.com/apps/web/artisan schedule:run >> /dev/null 2>&1
       ```
   *(Cron ini otomatis mengecek kesehatan RAM Go Engine tiap menit dan menghapus file lampiran media >7 hari setiap pukul 02:30 pagi agar SSD 100 GB Anda tetap lega).*

---

## Tahap 5: Login Dashboard & Tautkan Nomor WhatsApp

1. **Dashboard Operasional Pengguna:** buka `https://wa.domainanda.com/app`
   - Login memakai `WA_OWNER_EMAIL` & `WA_OWNER_PASSWORD`.
   - Masuk ke menu **Perangkat WhatsApp** → **Tambah Perangkat**.
   - Klik tombol **Scan QR** (atau **Pairing Code** 8 digit) → tautkan dari menu *Perangkat Tertaut* di WhatsApp ponsel Anda.
   - Salin **API Token** (`wag_...`) dari perangkat tersebut.
2. **Panel Super Admin (Monitoring Server & Paket SaaS):** buka `https://wa.domainanda.com/admin`
   - Anda dapat memantau pemakaian RAM mesin Go (`wa-engine`), jumlah sesi aktif, daftar workspace pelanggan, dan daftar paket harga (`Plans`) untuk persiapan SaaS Fase 2.

---

## Tahap 6: Cara Integrasi API v1 ke Sistem / Website Lain Anda (Migrasi dari Fonnte)

### A. Mengirim Pesan Teks dari Aplikasi Laravel / PHP Lain
```php
use Illuminate\Support\Facades\Http;

$response = Http::withToken('wag_TOKEN_DEVICE_ANDA')
    ->post('https://wa.domainanda.com/api/v1/messages', [
        'to' => '081234567890',
        'type' => 'text',
        'text' => 'Halo Budi, pembayaran pesanan #INV-1025 telah kami terima.',
        'options' => [
            'typing' => true,      // simulasi sedang mengetik 2 detik
            'delay_seconds' => 0,  // jeda tambahan opsional
        ],
        'metadata' => [
            'invoice_id' => 'INV-1025', // otomatis dikirim balik saat webhook delivered/read!
        ],
    ]);

$result = $response->json();
// $result['data']['id'] -> ULID pesan untuk pelacakan status
```

### B. Mengirim Dokumen PDF / Gambar via URL
```php
Http::withToken('wag_TOKEN_DEVICE_ANDA')
    ->post('https://wa.domainanda.com/api/v1/messages', [
        'to' => '081234567890',
        'type' => 'document', // bisa 'image', 'document', 'video', 'audio'
        'media_url' => 'https://tokoanda.com/invoices/INV-1025.pdf',
        'filename' => 'Invoice-INV-1025.pdf',
        'text' => 'Terlampir invoice resmi pesanan Anda.',
    ]);
```

### C. Menerima & Memverifikasi Webhook di Sistem Eksternal Anda
Isi **Webhook URL** pada pengaturan perangkat di Dashboard `/app`, lalu pasang *endpoint* penerima seperti contoh PHP berikut:

```php
$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$webhookSecret = 'whsec_SECRET_DARI_DASHBOARD_DEVICE';

$expected = 'sha256=' . hash_hmac('sha256', $rawBody, $webhookSecret);
if (! hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}

$payload = json_decode($rawBody, true);
$event = $payload['event'] ?? '';

if ($event === 'message.status') {
    // Status berubah: sent -> delivered -> read -> atau failed
    $messageId = $payload['message_id'];
    $status = $payload['status'];
    $invoiceId = $payload['metadata']['invoice_id'] ?? null;
} elseif ($event === 'message.received') {
    // Ada pesan balasan masuk dari pelanggan
    $from = $payload['from']; // contoh: 6281234567890
    $text = $payload['text'];
}

http_response_code(200);
echo json_encode(['received' => true]);
```

---

## Lampiran: Cara Menambah Server Worker Baru Saat SaaS Membesar (200+ Nomor)

Ketika jumlah nomor aktif kelak melewati kapasitas VPS pertama:
1. Sewa VPS kecil tambahan (misal 2 GB RAM Ubuntu 24.04) **tanpa perlu menginstal CloudPanel/MariaDB/PHP**.
2. Cukup salin folder `apps/wa-engine` & `deploy/` ke VPS baru tersebut dan jalankan `install-wa-engine.sh` (atur `WA_LISTEN_ADDR` ke IP privat/WireGuard VPN antara VPS utama dan VPS worker).
3. Buka `https://wa.domainanda.com/admin` → menu **WA Engine Nodes** → klik **Tambah Node**, masukkan URL dan `WA_INTERNAL_SECRET` worker baru tersebut.
4. Selesai! Setiap perangkat baru pelanggan otomatis diarahkan ke node yang paling longgar tanpa mengubah satu baris kode pun.
