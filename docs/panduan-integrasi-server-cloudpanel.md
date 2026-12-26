# Panduan Integrasi & Deployment Server: wa.yodi.my.id (CloudPanel)

Panduan ini disesuaikan khusus dengan kredensial server Anda di Contabo/CloudPanel:
- **Domain:** `wa.yodi.my.id`
- **Site User:** `wa-yodi`
- **Path Root Proyek:** `/home/wa-yodi/htdocs/wa.yodi.my.id`
- **GitHub Repository:** `https://github.com/fakihAlim/wayodi.git`

---

> [!NOTE]
> ### Mengenal Dua User di Server Anda:
> 1. **`wa-yodi` (Site User):** User biasa khusus website ini (tidak punya hak `sudo`). Digunakan untuk mengelola file web, git clone, composer, dan artisan.
> 2. **`root`:** User administrator server VPS Contabo Anda. Digunakan untuk instalasi systemd, supervisor, dan menjalankan service background.
> 
> *Jika terminal Anda menampilkan `wa-yodi@vmi...$`, Anda **sudah** berada di user `wa-yodi` (tidak perlu mengetik `sudo su - wa-yodi`). Untuk berpindah ke `root`, ketik `su -` lalu masukkan password root VPS Anda.*

---

## Tahap 1: Pengaturan di Dashboard CloudPanel

1. **Pastikan Root Directory Benar:**
   - Masuk ke CloudPanel &rarr; buka site **`wa.yodi.my.id`** &rarr; tab **Settings**.
   - Pada kolom **Root Directory \***, isi:
     ```text
     wa.yodi.my.id/apps/web/public
     ```
     *(Pastikan teks abu-abu di bawahnya tertulis `/home/wa-yodi/htdocs/wa.yodi.my.id/apps/web/public`).*
   - Klik **Save**.

2. **Buat Database MariaDB:**
   - Buka tab **Databases** &rarr; **Add Database**.
   - Masukkan contoh:
     - **Database Name:** `wagateway_db`
     - **Database User Name:** `wagateway_user`
     - **Database User Password:** *(buat password kuat dan catat)*

---

## Tahap 2: Clone Repository (Sebagai User `wa-yodi`)

Buka terminal SSH Anda. Karena Anda login sebagai **`wa-yodi`**:

```bash
# 1. Pindah ke direktori website
cd /home/wa-yodi/htdocs/wa.yodi.my.id

# 2. Bersihkan file bawaan CloudPanel
rm -rf * .env* .git*

# 3. Clone repository dari GitHub
git clone https://github.com/fakihAlim/wayodi.git .
```

---

## Tahap 3: Pasang & Kompilasi Go Engine (Sebagai User `root`)

Langkah ini memerlukan akses administrator. Pindah ke `root`:

```bash
# Masuk sebagai root (masukkan password root VPS Anda saat diminta)
su -
```

Jalankan skrip instalasi otomatis:

```bash
bash /home/wa-yodi/htdocs/wa.yodi.my.id/deploy/scripts/install-wa-engine.sh
```

Skrip ini akan otomatis:
- Mengunduh & memasang Go toolchain jika belum ada.
- Mengompilasi engine whatsmeow (`CGO_ENABLED=0`).
- Mengamankan memori dengan batas `MemoryMax=1536M` agar RAM VPS tetap hemat.
- Menjalankan `wa-engine.service` di `127.0.0.1:8081`.

Setelah selesai, periksa file konfigurasi engine:

```bash
cat /opt/wa-engine/.env
```

Salin nilai `WA_INTERNAL_SECRET` yang tercetak (misal: `a1b2c3...`). Pastikan `WA_LARAVEL_CALLBACK_URL` mengarah ke domain Anda:
```ini
WA_LARAVEL_CALLBACK_URL=https://wa.yodi.my.id/api/internal/wa-events
```

Jika ada yang diedit, restart service engine:
```bash
systemctl restart wa-engine
```

---

## Tahap 4: Konfigurasi Laravel 13 & Filament v5 (Sebagai User `wa-yodi`)

Keluar dari `root` dan kembali ke user `wa-yodi`:

```bash
exit
```
*(Prompt terminal kembali menjadi `wa-yodi@...$`)*

Sekarang masuk ke folder aplikasi web:

```bash
cd /home/wa-yodi/htdocs/wa.yodi.my.id/apps/web

# Salin file environment
cp .env.example .env

# Edit .env
nano .env
```

Sesuaikan baris-baris berikut di `.env`:

```ini
APP_NAME="WA Gateway"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://wa.yodi.my.id

# MariaDB CloudPanel (sesuai yang Anda buat di Tahap 1)
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wagateway_db
DB_USERNAME=wagateway_user
DB_PASSWORD=password_db_anda

# Redis CloudPanel (Gunakan index terpisah agar tidak bentrok)
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
REDIS_DB=3
REDIS_CACHE_DB=4

# WA Gateway Engine
SAAS_REGISTRATION_ENABLED=false
WA_DEFAULT_COUNTRY_CODE=62
WA_MEDIA_RETENTION_DAYS=7
WA_NODE_ID=local-node-1
WA_ENGINE_URL=http://127.0.0.1:8081
WA_INTERNAL_SECRET=masukkan_secret_yang_disalin_dari_Tahap_3

# Akun Login Utama Anda
WA_OWNER_NAME="Yodi"
WA_OWNER_EMAIL="admin@yodi.my.id"
WA_OWNER_PASSWORD="PasswordKuatAnda123!"
```
*Simpan file dengan menekan `Ctrl + O`, lalu `Enter`, lalu `Ctrl + X`.*

Jalankan instalasi dependensi, migrasi tabel, dan optimasi:

```bash
php8.3 /usr/local/bin/composer install --no-dev --optimize-autoloader
php8.3 artisan key:generate --force
php8.3 artisan migrate --seed --force
php8.3 artisan storage:link
php8.3 artisan filament:assets
php8.3 artisan filament:optimize
php8.3 artisan optimize
```

---

## Tahap 5: Aktifkan Background Queue Worker & Cronjob

### A. Supervisor Worker (Sebagai `root`):
Pindah kembali ke `root`:

```bash
su -
```

Salin dan sesuaikan konfigurasi supervisor:

```bash
apt update && apt install -y supervisor

cat > /etc/supervisor/conf.d/wagateway-worker.conf << 'EOF'
[program:wagateway-wa-priority]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php8.5 /home/wa-yodi/htdocs/wa.yodi.my.id/apps/web/artisan queue:work redis --queue=wa-priority,wa-outbound --sleep=1 --tries=1 --timeout=90 --memory=256 --max-jobs=1000
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=wa-yodi
numprocs=2
redirect_stderr=true
stdout_logfile=/home/wa-yodi/logs/worker-wa-priority.log
stopwaitsecs=30

[program:wagateway-wa-broadcast]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php8.5 /home/wa-yodi/htdocs/wa.yodi.my.id/apps/web/artisan queue:work redis --queue=wa-broadcast --sleep=2 --tries=1 --timeout=90 --memory=256 --max-jobs=1000
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=wa-yodi
numprocs=1
redirect_stderr=true
stdout_logfile=/home/wa-yodi/logs/worker-wa-broadcast.log
stopwaitsecs=30

[program:wagateway-webhooks]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php8.5 /home/wa-yodi/htdocs/wa.yodi.my.id/apps/web/artisan queue:work redis --queue=webhooks,default --sleep=2 --tries=3 --timeout=30 --memory=256 --max-jobs=1000
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=wa-yodi
numprocs=2
redirect_stderr=true
stdout_logfile=/home/wa-yodi/logs/worker-webhooks.log
stopwaitsecs=30
EOF

# Buat folder log jika belum ada
mkdir -p /home/wa-yodi/logs
chown -R wa-yodi:wa-yodi /home/wa-yodi/logs

# Muat dan jalankan worker
supervisorctl reread
supervisorctl update
supervisorctl status
```

Keluar dari root:
```bash
exit
```

---

### B. Cronjob Pemeliharaan (Di CloudPanel):
1. Buka site `wa.yodi.my.id` di CloudPanel &rarr; tab **Cron Jobs** &rarr; klik **Add Cron Job**.
2. Atur:
   - **Template:** Every Minute (`* * * * *`)
   - **Command:**
     ```bash
     /usr/bin/php8.3 /home/wa-yodi/htdocs/wa.yodi.my.id/apps/web/artisan schedule:run >> /dev/null 2>&1
     ```
3. Klik **Save**.

---

## Tahap 6: Akses Dashboard & Tautkan Nomor WhatsApp

1. Buka browser: **`https://wa.yodi.my.id/app`**
2. Login menggunakan email & password yang Anda isi di `.env` (misal: `admin@yodi.my.id` / `PasswordKuatAnda123!`).
3. Masuk ke menu **Perangkat WhatsApp** &rarr; klik **Tambah Perangkat WA**.
4. Buka halaman perangkat &rarr; klik **Tautkan WA**:
   - Pindai **QR Code** langsung dari WhatsApp ponsel Anda (*Perangkat Tertaut*).
   - Atau masukkan nomor HP untuk mendapatkan **Pairing Code 8-Digit**.
5. Salin **API Token** (`wag_...`) dan **Webhook Secret** dari tombol *API Token & Secret*.

---

## Tahap 7: Contoh Kirim Pesan dari Aplikasi Eksternal Anda

```bash
curl -X POST "https://wa.yodi.my.id/api/v1/messages" \
  -H "Authorization: Bearer wag_TOKEN_PERANGKAT_ANDA" \
  -H "Content-Type: application/json" \
  -d '{
    "to": "081234567890",
    "type": "text",
    "text": "Halo, ini pesan uji coba dari WA Gateway!",
    "options": {
      "typing": true
    }
  }'
```
