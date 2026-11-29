# Blueprint & Rencana Pengembangan: WhatsApp API Gateway (SaaS-Ready)

Dokumen referensi proyek di workspace `webapi`.

## Stack Utama
- **Web, Dashboard & REST API v1:** Laravel 13 + Filament v5 (Livewire v4)
- **WhatsApp Session Engine:** Go (`go.mau.fi/whatsmeow`) — `apps/wa-engine` (`127.0.0.1:8081`, SQLite WAL session store)
- **Database & Antrean:** MariaDB (CloudPanel) + Redis (Queue & Per-Device Anti-Ban Lock)
- **Target Server:** Ubuntu 24.04 LTS, 4 vCPU, 8 GB RAM (~3,7 GB tersedia), 100 GB SSD, CloudPanel + Nginx

## Tahapan Eksekusi Fase 1 (Internal Operation, SaaS-Ready Foundation)
1. **Tahap 1.1:** Inisialisasi Monorepo & Mesin WhatsApp Go (`apps/wa-engine` dengan `whatsmeow`, QR, Pairing Code, kirim teks/media 1-on-1, validasi nomor, abaikan grup `@g.us`, callback status `sent/delivered/read` & pesan masuk).
2. **Tahap 1.2:** Inisialisasi Laravel 12 + Filament v3 (`apps/web`), migrasi database multi-tenant (`tenants`, `plans`, `subscriptions`, `wa_nodes`, `devices`, `contacts`, `messages`, `webhook_deliveries`), `QuotaGuardService`, dan antrean Redis berjeda per-device.
3. **Tahap 1.3:** REST API v1 bersih (`/api/v1/device`, `/api/v1/messages`, `/api/v1/numbers/check`, `/api/v1/contacts`) + Outbound Webhook ber-HMAC SHA-256 dengan retry otomatis.
4. **Tahap 1.4:** Dashboard Operasional User (`/app`: Device + QR/Pairing Modal, Kontak + Import CSV, Tes Kirim, Monitoring Status Pengiriman Real-Time, Log Webhook, Panduan API) & Panel Super Admin dasar (`/admin`: WA Nodes & Plans).
5. **Tahap 1.5:** Konfigurasi deployment CloudPanel (`deploy/`: Systemd `wa-engine.service`, Supervisor worker, auto-prune media 7 hari) & pengujian menyeluruh.

## Tahapan Ekspansi Berikutnya
- **Fase 2 (SaaS & Billing):** Landing page, registrasi publik + verifikasi WA OTP, paket langganan, Payment Gateway (Tripay/Midtrans/Duitku), perpanjangan kuota/masa aktif otomatis, serta manajemen multi-VPS `wa_nodes`.
- **Fase 3 (Otomasi Lanjutan):** Broadcast terjadwal, Auto-reply/Chatbot, dukungan Grup WA, Device Rotator, dan Live Chat Inbox.
