# Spesifikasi Proyek — WA Gateway Yodi (`wa.yodi.my.id`)

> **Dokumen handoff untuk agen AI / developer.**  
> **Terakhir diperbarui:** `2026-12-25` (setelah commit **`450fa91`**, pembaruan performa, media permanen, auto-download, autoreply, keamanan, & UI compact)  
> **Repositori:** `https://github.com/fakihAlim/wayodi`  
> **Keamanan:** Dokumen ini sengaja **tidak memuat** password, API key, token, atau secret apa pun. Kredensial lokal ada di `KREDENSIAL_DAN_PANDUAN_SISTEM.md` (git-ignored) dan `.env` server.

---

## 1. Gambaran Umum

Platform **SaaS Multi-Tenant WhatsApp API Gateway** (terinspirasi dari Fonnte dan `aldinokemal/go-whatsapp-web-multidevice` / GOWA) yang terdiri dari dua layanan utama:

1. **Go WhatsApp Engine (`apps/wa-engine`)** — Engine multi-device berbasis pure Go (`whatsmeow` + `modernc.org/sqlite` WAL per perangkat), ringan (~3–10 MB RAM per sesi).
2. **Laravel Control Plane (`apps/web`)** — Panel multi-tenant Filament v5 + REST API v1 + queue worker anti-ban + Shared Inbox Multi-CS + Broadcast/Campaign + Billing Xendit + Integrasi Chatwoot.

---

## 2. Tech Stack & Versi Aktual

| Komponen | Teknologi / Versi |
| :--- | :--- |
| **Web / Control Plane** | Laravel `^13.17`, Filament `~5.0`, PHP `^8.3` (VPS: PHP **8.5**), `chillerlan/php-qrcode ^5.0`, `predis/predis ^3.8` |
| **WhatsApp Engine** | Go `1.26.0`, `go.mau.fi/whatsmeow v0.0.0-20261127144454-3fe87b230cba`, `google.golang.org/protobuf v1.36.12`, `modernc.org/sqlite v1.63.0` |
| **Database** | MariaDB (Laravel produksi) + SQLite WAL terisolasi per perangkat (`<device_id>.db` di `wa-engine`) |
| **Queue & Cache** | Queue worker Supervisor (`--queue=wa-outbound,webhooks,default`), Cron scheduler setiap menit |
| **Target VPS** | Ubuntu 24.04 LTS, CloudPanel v2, Nginx, MariaDB, Redis, PHP 8.5 |
| **Domain / Panel** | `https://wa.yodi.my.id` · Tenant Panel: `/app` · Super Admin: `/admin` |

---

## 3. Struktur Direktori Utama

```text
webapi/
├── apps/
│   ├── wa-engine/
│   │   ├── cmd/server/main.go               # Inisialisasi DeviceProps (Chrome macOS, RequireFullSync), HTTP server, graceful shutdown
│   │   ├── internal/config/config.go        # Env config (node, listen addr, secret, sessions dir, media dir, full history sync)
│   │   ├── internal/api/server.go           # Internal HTTP API (diamankan X-Node-Secret)
│   │   ├── internal/session/manager.go      # Manajemen sesi whatsmeow, send/reply/edit/react/revoke/read, group ops, history sync, media >5MB
│   │   └── internal/webhook/notifier.go     # Dispatcher event ke Laravel (HMAC-SHA256, 4 worker, 5x retry backoff, graceful drain)
│   └── web/
│       ├── app/
│       │   ├── Console/Commands/            # sync-nodes, process-campaigns, prune-media
│       │   ├── Filament/Admin/              # Panel /admin (Plan, Tenant, WaNode, AlertSettings, Widget)
│       │   ├── Filament/App/
│       │   │   ├── Pages/                   # SharedInbox, TeamAgents, SendTestMessage, BroadcastMessage, Billing, ChatwootIntegration, ApiDocumentation, IntegrationGuide
│       │   │   └── Resources/               # Device, Contact, ContactGroup, Campaign, Message, WebhookDelivery
│       │   ├── Http/Controllers/
│       │   │   ├── MessageMediaController.php          # Proxy/serve media inline (lokal & stream >5MB dari wa-engine)
│       │   │   └── Api/
│       │   │       ├── Internal/WaEngineEventController.php
│       │   │       ├── V1/                  # DeviceApi, MessageApi, GroupApi, ContactApi, NumberCheckApi
│       │   │       └── Webhooks/            # XenditWebhookController, ChatwootWebhookController
│       │   ├── Jobs/                        # SendWhatsAppMessageJob (anti-ban spacing), DispatchWebhookJob, RecordWorkerHeartbeatJob
│       │   ├── Models/                      # Tenant, User, Plan, Subscription, Invoice, WaNode, Device, Contact, ContactGroup, Conversation, Message, Campaign, CampaignRecipient, WebhookDelivery, SystemSetting
│       │   └── Services/
│       │       ├── WaEngineClient.php       # HTTP client Laravel -> Go wa-engine
│       │       ├── MessageDispatcher.php    # Validasi nomor/@g.us, reservasi kuota, auto-create Conversation, enqueue job
│       │       ├── InboxService.php         # reply, edit, react, revoke, sendSpecial (loc/contact/poll), assign, status, markAsRead
│       │       ├── ChatwootService.php      # Konfigurasi per device (SystemSetting chatwoot:{id}) & sinkronisasi 2 arah
│       │       ├── CampaignDispatcher.php   # Eksekusi campaign terjadwal
│       │       ├── QuotaGuardService.php    # Reservasi/refund kuota pesan bulanan
│       │       ├── PhoneNormalizer.php      # Normalisasi 08... -> 62... (menolak @g.us/broadcast)
│       │       └── Billing/                 # Contracts/PaymentGatewayDriver, XenditGatewayDriver, BillingService
│       ├── config/wagateway.php             # Konfigurasi gateway, default node, media, dan xendit
│       ├── database/migrations/             # 6 file migrasi (lihat Bagian 4)
│       ├── database/seeders/DatabaseSeeder.php
│       ├── resources/views/filament/app/pages/
│       └── routes/                          # web.php, api.php, console.php
├── tester/                                  # Tester PHP native interaktif (legacy/dev tool)
└── PROJECT_SPEC.md                          # File ini
```

---

## 4. Database, Migrasi & Model

### Migrasi yang Ada (`apps/web/database/migrations/`)
1. `0001_01_01_000000_create_users_table.php`
2. `0001_01_01_000001_create_cache_table.php`
3. `0001_01_01_000002_create_jobs_table.php`
4. `2026_11_29_000001_create_saas_and_gateway_tables.php`
5. `2026_12_16_000001_add_alerts_campaigns_and_inbox_tables.php`
6. `2026_12_19_000001_add_group_and_revoke_support.php` *(melebarkan `phone_number` ke 80 char, menambah `conversations.is_group`, `messages.is_revoked`, `revoked_at`, `revoked_by`)*
7. `2026_12_24_000001_add_performance_indexes.php` *(composite index pada `messages` dan `conversations` untuk menghindari `filesort`)*
8. `2026_12_24_000002_add_auto_download_media_flags.php` *(`auto_download_media` pada `contacts` dan `conversations`)*
9. `2026_12_25_000001_add_platform_enhancements.php` *(`is_pinned`/`is_archived`/`is_muted`/`labels` di `conversations`, `is_internal_note`/`is_edited` di `messages`, `is_opted_out`/`opted_out_at` di `contacts`, `jitter_max_sec`/`send_window_start`/`send_window_end` di `campaigns`, serta tabel baru `quick_replies`, `auto_reply_rules`, dan `audit_logs`)*

### Penyimpanan Metadata Tanpa Migrasi Tambahan
* **`messages.metadata` (JSON):** `reply_message_id`, `reply_sender`, `reply_text`, `quoted_message_id`, `mentions`, `edited`, `edited_at`, `original_body`, `reactions` (map actor → emoji), `media_node_id`, `media_size`, `latitude`/`longitude`/`location_name`/`location_address`, `contact_name`/`contact_phone`/`vcard`, `poll_question`/`poll_options`/`poll_selectable_count`, `forward`, `link_preview`, `view_once`, `chatwoot_message_id`.
* **`system_settings`:** Pengaturan Chatwoot per device disimpan pada key `chatwoot:{device_id}` dalam format JSON.

### 5 Paket Harga Publik (`DatabaseSeeder.php`, Text Only)
| Slug | Nama | Harga / Bulan | Kuota Pesan | CS Agent (`features.max_cs_agents`) |
| :--- | :--- | ---: | :--- | :---: |
| `free` | Free | Rp 0 | 1.000 | 0 |
| `lite` | Lite | Rp 25.000 | 1.000 | 0 |
| `regular` | Regular | Rp 66.000 | 10.000 | 2 |
| `regular-pro` | Regular Pro | Rp 110.000 | 25.000 | 2 |
| `master` | Master | Rp 175.000 | Unlimited (`null`) | 4 |

*(Plus paket `internal-unlimited` privat untuk admin internal. Paket placeholder lama `starter` & `pro-business` dinonaktifkan otomatis.)*

---

## 5. Daftar Endpoint API

### A. Go `wa-engine` Internal API (Header `X-Node-Secret`)
| Method | Endpoint | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/health` | Status node, uptime, active sessions, memory, goroutines |
| `GET` | `/sessions` · `/sessions/{id}` | Daftar / snapshot sesi perangkat |
| `POST` | `/sessions/{id}/connect` | Pairing QR atau Pairing Code (`Chrome (macOS)`) |
| `POST` | `/sessions/{id}/reconnect` | Paksa sambung ulang sesi perangkat |
| `POST` | `/sessions/{id}/disconnect` | Putus koneksi / logout (`logout: true`) |
| `POST` | `/sessions/{id}/messages/send` | Kirim `text`, `image`, `video`, `audio`, `document`, `sticker`, `location`, `contact`, `poll` (+ `reply_*`, `mentions`, `forward`, `link_preview`, `view_once`) |
| `POST` | `/sessions/{id}/messages/read` | Kirim read receipt |
| `POST` | `/sessions/{id}/messages/{msgId}/revoke` | Hapus pesan untuk semua |
| `POST` | `/sessions/{id}/messages/{msgId}/edit` | Edit isi pesan teks |
| `POST` | `/sessions/{id}/messages/{msgId}/react` | Kirim / hapus reaksi emoji |
| `POST` | `/sessions/{id}/numbers/check` | Validasi nomor terdaftar WA (maks 500/req) |
| `GET` | `/sessions/{id}/groups` | Daftar grup aktif (cache nama 15 menit) |
| `POST` | `/sessions/{id}/groups` | Buat grup baru (nama maks 25 char) |
| `POST` | `/sessions/{id}/groups/join` | Gabung grup via invite link / kode |
| `GET` | `/sessions/{id}/groups/{jid}` | Detail grup & anggota |
| `PATCH` | `/sessions/{id}/groups/{jid}` | Ubah nama / deskripsi (topic) grup |
| `PATCH` | `/sessions/{id}/groups/{jid}/settings` | Atur `announce`, `locked`, `approval_mode`, `ephemeral_sec` (`0\|86400\|604800\|7776000`) |
| `POST` | `/sessions/{id}/groups/{jid}/participants` | `add` / `remove` / `promote` / `demote` anggota |
| `GET` | `/sessions/{id}/groups/{jid}/invite-link` | Ambil / reset (`?reset=true`) tautan undangan |
| `POST` | `/sessions/{id}/groups/{jid}/leave` | Keluar dari grup |
| `GET` | `/sessions/{id}/media/{mediaId}` | Stream media besar (> 5 MB) dari `WA_MEDIA_DIR` |
| `GET` | `/sessions/{id}/contacts/{jid}/avatar` | URL foto profil (cache 30 menit) |

### B. Laravel REST API v1 (`Bearer <DEVICE_API_TOKEN>`, rate limit `120/min`)
* `GET /api/v1/device` · `POST /api/v1/device/reconnect`
* `GET /api/v1/messages` · `POST /api/v1/messages` · `GET /api/v1/messages/{id}`
* `POST /api/v1/messages/read` · `POST /api/v1/messages/{id}/revoke` · `POST /api/v1/messages/{id}/edit` · `POST /api/v1/messages/{id}/react`
* `GET /api/v1/groups` · `POST /api/v1/groups` · `POST /api/v1/groups/join` · `GET /api/v1/groups/{jid}` · `PATCH /api/v1/groups/{jid}` · `PATCH /api/v1/groups/{jid}/settings` · `POST /api/v1/groups/{jid}/participants` · `GET /api/v1/groups/{jid}/invite-link` · `POST /api/v1/groups/{jid}/leave`
* `GET /api/v1/contacts` · `POST /api/v1/contacts` · `GET /api/v1/contacts/{jid}/avatar`
* `POST /api/v1/numbers/check`

### C. Callback & Webhook Endpoints
* `POST /api/internal/wa-events` — callback event dari `wa-engine` (`X-Node-Secret`, `X-Node-Signature: sha256=...`). Event: `device.qr`, `device.pairing_code`, `device.status`, `message.status`, `message.received` (termasuk `is_history`), `message.revoked`, `message.edited`.
* `POST /api/webhooks/xendit` — callback Xendit Invoice v2 (`x-callback-token`). Status: `PAID`/`SETTLED` (transaksi atomik `lockForUpdate`), `EXPIRED`.
* `POST /api/webhooks/chatwoot/{device}` — balasan agen publik dari Chatwoot (`?secret=...` atau `X-Chatwoot-Secret`, anti-loop via `content_attributes.wa_source`).
* `GET /media/messages/{message}` (`auth`) — menyajikan media inline (`Content-Disposition: inline`, deteksi MIME `finfo`/`Storage::mimeType`, `nosniff`, `Cache-Control: private`), otomatis streaming dari `wa-engine` untuk file > 5 MB.

---

## 6. Fitur Utama yang Sudah Aktif

* **Identitas stealth & stabilitas Go:** `DeviceProps.PlatformType = CHROME`, `OS = macOS 14.5.0`, `PairPhone = "Chrome (macOS)"`, `RequireFullSync` via `WA_FULL_HISTORY_SYNC` (default `true`), auto-reconnect backoff (`3s, 8s, 20s, 45s`), handler `KeepAliveTimeout`/`TemporaryBan`/`ClientOutdated`/`PairError`, cache TTL `GetGroupInfo` (15m) & avatar (30m), retry webhook 5× (`0s, 2s, 5s, 15s, 30s`) + graceful drain.
* **Sinkronisasi penuh pesan masuk/keluar:** `unwrapMessage()` membuka `DeviceSentMessage`, `EphemeralMessage`, `ViewOnceMessage`, `ViewOnceMessageV2`, `ViewOnceMessageV2Extension`, `DocumentWithCaptionMessage`, `EditedMessage`; resolusi `@lid` via `Store.LIDs.GetPNForLID()` dan `PnJID` pada `HistorySync`.
* **Shared Inbox bergaya WhatsApp Web / GOWA:** light & dark mode penuh (`.wa-inbox` / `.dark .wa-inbox`), avatar inisial berwarna, filter `Semua/Saya/Belum ada CS/Grup/Open/Selesai`, pemisah tanggal, centang status, quoted reply, reaksi `👍`/`❤️`, edit teks keluar, hapus untuk semua, forward pesan, panel kirim cepat `Lokasi`/`Kontak`/`Poll`, preview gambar/stiker/video/audio inline, sinkronisasi mark-as-read.
* **Broadcast & Manual Send:** paste pemisah `;`/koma/enter, upload CSV, deduplikasi otomatis, tag `{name}`/`{phone}`, dropdown cepat grup aktif (`@g.us`), `SendTestMessage` mendukung `sticker`/`location`/`contact`/`poll`/`link_preview`/`view_once`/`forward`.
* **Billing Xendit:** driver HTTP murni tanpa dependency Composer tambahan + halaman Filament **Paket & Billing**.
* **Integrasi Chatwoot dua arah:** konfigurasi per perangkat + tombol **Tes Koneksi**.
* **Scheduler (`apps/web/routes/console.php`):** `wagateway:sync-nodes` (tiap menit), `wagateway:process-campaigns` (tiap menit), `wagateway:prune-media` (harian `02:30`).

---

## 7. Environment Variables Penting (Nama Saja)

### Go `wa-engine` (`/opt/wa-engine/.env`)
`WA_NODE_ID`, `WA_LISTEN_ADDR` (`127.0.0.1:8081`), `WA_INTERNAL_SECRET`, `WA_SESSIONS_DIR`, `WA_MEDIA_DIR` (default parent `WA_SESSIONS_DIR` + `/media`), `WA_LARAVEL_CALLBACK_URL`, `WA_LOG_LEVEL` (`INFO`), `WA_MAX_MEDIA_MB` (`16`), `WA_AUTO_DOWNLOAD_MAX_MB` (`500`, `0` = unlimited), `WA_FULL_HISTORY_SYNC` (`true`).

### Laravel (`apps/web/.env`)
`SAAS_REGISTRATION_ENABLED`, `WA_DEFAULT_COUNTRY_CODE`, `WA_DISPLAY_TIMEZONE` (`Asia/Jakarta`), `WA_MEDIA_RETENTION_DAYS` (`0` = permanen), `WA_MAX_UPLOAD_KB`, `WA_DISK_ALERT_PERCENT` (`80`), `WA_USE_X_ACCEL_REDIRECT` (`false`), `WA_X_ACCEL_PREFIX` (`/protected-media`), `WA_ALLOW_PRIVATE_WEBHOOKS` (`false`), `WA_ENFORCE_PLAN_FEATURES` (`true`), `WA_NODE_ID`, `WA_NODE_NAME`, `WA_ENGINE_URL`, `WA_INTERNAL_SECRET`, `WA_NODE_MAX_SESSIONS`, `WA_OWNER_NAME`, `WA_OWNER_EMAIL`, `WA_OWNER_PASSWORD`, `XENDIT_SECRET_KEY`, `XENDIT_WEBHOOK_TOKEN`, `XENDIT_BASE_URL`, `XENDIT_INVOICE_DURATION`, `XENDIT_CURRENCY`.

---

## 8. Deploy Produksi & Gotchas Penting (Wajib Dibaca Agen Lain!)

1. **Lokasi asli binary `wa-engine.service` di VPS:**
   * `WorkingDirectory=/opt/wa-engine`
   * `ExecStart=/opt/wa-engine/wa-engine` *(bukan `/usr/local/bin/wa-engine`!)*
   * Owner file harus **`waengine:waengine`**.
   * Wajib gunakan flag **`-buildvcs=false`** saat `go build` di VPS (karena kepemilikan repo Git oleh user non-root).
   * Build ke `.new` lalu `mv` agar tidak terkena `text file busy`.
2. **Permission Laravel setelah `php8.5 artisan optimize` sebagai `root`:**
   * PHP-FPM CloudPanel berjalan sebagai user **`wa-yodi`**, jadi selalu jalankan `chown -R wa-yodi:wa-yodi storage bootstrap/cache`.
3. **Nama queue Supervisor (terpisah prioritas vs broadcast):**
   * Worker prioritas wajib mendengarkan `--queue=wa-priority,wa-outbound` (`numprocs=2`).
   * Worker broadcast mendengarkan `--queue=wa-broadcast` (`numprocs=1`).
   * Worker webhook mendengarkan `--queue=webhooks,default` (`numprocs=2`).
   * Lihat konfigurasi terbaru di `deploy/supervisor/wagateway-worker.conf`.
4. **Gotcha Blade Laravel 13:**
   * **Jangan pernah** mencampur `@php(...)` inline dengan blok `@php ... @endphp` di file `.blade.php` yang sama! `BladeCompiler::storePhpBlocks()` akan menelan HTML di antaranya dan menyebabkan `500 ParseError: syntax error, unexpected identifier "style"`. Gunakan blok eksplisit `@php ... @endphp` di seluruh file.
5. **Lingkungan lokal Windows (`G:\My Drive\APPS\webapi`):**
   * Boot penuh Laravel (`artisan test` / `require bootstrap/app.php`) di Google Drive sangat lambat karena overhead FUSE. Untuk verifikasi cepat gunakan `php -l`, `BladeCompiler::compileString()` standalone, dan `go test ./... && go build ./cmd/server`.
6. **Perintah Deploy Standar di VPS:**
```bash
cd /home/wa-yodi/htdocs/wa.yodi.my.id
git -c safe.directory=* pull origin main

# Rebuild & restart Go wa-engine
cd apps/wa-engine && \
go build -v -buildvcs=false -o /opt/wa-engine/wa-engine.new ./cmd/server && \
chown waengine:waengine /opt/wa-engine/wa-engine.new && \
chmod +x /opt/wa-engine/wa-engine.new && \
mv /opt/wa-engine/wa-engine.new /opt/wa-engine/wa-engine && \
systemctl restart wa-engine.service

# Migrate, seed (bila perlu), rebuild cache Laravel, rapikan permission, restart worker
cd ../web
php8.5 artisan migrate --force
php8.5 artisan db:seed --force
php8.5 artisan optimize:clear
php8.5 artisan view:clear
chown -R wa-yodi:wa-yodi storage bootstrap/cache
php8.5 artisan optimize
chown -R wa-yodi:wa-yodi storage bootstrap/cache
supervisorctl restart all
```

---

## 9. Ringkasan Pembaruan Terbaru (24–25 Des 2026) & Backlog Tersisa

### Sudah Diimplementasikan
* **Performa & Antrean:** non-blocking `markAsRead()` (`defer()` + timeout 2s + `connectTimeout`), window 60 pesan terbaru + tombol "Muat pesan lebih lama" di Shared Inbox, query `OR` dipecah menjadi 2 query terindeks, `preload="none"` pada video/audio, `wire:poll.visible.6s`, lazy `loadGroups` (`wire:init` + cache 5 menit), `reserveOutboundBatch` & `queueOutboundBatch` (1x reservasi kuota & 1x simpan file), pemisahan queue `wa-priority` vs `wa-broadcast`, serta opsional Nginx `X-Accel-Redirect` di `MessageMediaController`.
* **Media Permanen & Auto-Download:** retensi default `WA_MEDIA_RETENTION_DAYS=0` (jadwal `prune-media` dinonaktifkan), toggle `Auto Media` per kontak/chat/grup (`GET/PUT /sessions/{id}/auto-download`), streaming disk `DownloadToFile` di Go `wa-engine` (live & `HistorySync`), backfill media saat `Sync Pesan`, indikator ukuran file & `media_download_error`.
* **Anti-Revoke & Multi-Edit:** buffer cache `pending_revoke` untuk mencegah race condition, badge `Dihapus` & `edit_history` multi-versi di Shared Inbox & Status Pengiriman, serta filter `Hapus/Edit`.
* **CS Tools & Autoreply:** Pin, Mute, Arsip, Unread, Label percakapan, filter per perangkat & tipe media, **Catatan Internal CS** (`is_internal_note`), **QuickReply** (`/template`), **AutoReplyRule** (`exact`, `contains`, `starts_with`, `regex`, opsional Google Sheets CSV URL), dan **opt-out otomatis** (`STOP`/`UNSUB`/`BERHENTI`).
* **Broadcast + Campaign + Keamanan:** Broadcast terintegrasi ke `Campaign` (Pause/Resume/Cancel, progres %, `jitter_max_sec`, `send_window_start`/`send_window_end`, skip opt-out), hard enforcement `plans.features` (`media_send`, `max_cs_agents`, `autoreply_spreadsheet`), **SSRF Guard** (`WebhookUrlGuard`), **AuditLogResource** (`/admin`), peringatan & widget pemakaian disk (`HealthAlertService` & `AdminInfrastructureOverview`), unit test `WebhookUrlGuardAndAutoReplyTest`, dan GitHub Actions CI (`.github/workflows/ci.yml`).
* **UI Compact Dua-Kartu:** gaya compact locked-viewport ala Shared Inbox (`.gw-split-*` di `theme-gowa.blade.php`) diterapkan ke `SendTestMessage`, `BroadcastMessage`, `ListMessages`, `ListContacts`, `ListCampaigns`, dan `ListDevices`.

### Backlog Tersisa (Memerlukan Kredensial / Infrastruktur Eksternal)
* **Aktivasi live Xendit:** menunggu `XENDIT_SECRET_KEY` & `XENDIT_WEBHOOK_TOKEN` produksi.
* **Cloudflare R2 / S3 Media Archive & Nginx `X-Accel-Redirect`:** konfigurasi bucket R2 (`AWS_*` di `.env`) dan blok `location /protected-media/` di Nginx VPS bila ruang SSD mulai penuh.
* **Real-time WebSocket (Laravel Reverb) & 2FA `/admin`:** memerlukan paket Composer tambahan & daemon Reverb terpisah.
* **Newsletter/Channels, Status/Stories, MCP Server (AI Agent), VoIP (`gowa-voip`).**
* **Re-pair untuk History Sync penuh:** `WA_FULL_HISTORY_SYNC=true` berlaku untuk sesi baru / perangkat yang di-pair ulang.
