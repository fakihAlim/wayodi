# WA Gateway — Multi-Device WhatsApp API Platform (SaaS-Ready)

Platform **WhatsApp API Gateway** ringan dan terukur (setara Fonnte) dengan arsitektur **Laravel 13 + Filament v5 + MariaDB + Redis + Go (`whatsmeow`)**, dirancang khusus untuk efisiensi tinggi di server **Ubuntu 24.04 + CloudPanel**.

## Struktur Monorepo
- `apps/web` — Aplikasi utama **Laravel 13 + Filament v5**:
  - **Dashboard Operasional (`/app`)**: Multi-device QR & Pairing Code 8-digit, Buku Kontak (+ Import/Export CSV & Cek Nomor WA), Kirim Pesan Manual, Pantauan Status Pengiriman Real-Time (`Queued` &rarr; `Sent` &rarr; `Delivered` &rarr; `Read` / `Failed`), Log Webhook, dan Dokumentasi REST API v1.
  - **Panel Super Admin (`/admin`)**: Manajemen Multi-Server `WA Engine Nodes`, Paket Langganan (`Plans`), dan `Workspace` pelanggan.
  - **Clean JSON REST API v1 (`/api/v1/*`)**: Kirim pesan teks & media/dokumen 1-on-1, cek status pesan, validasi nomor WA, sinkronisasi kontak, serta Outbound Webhook ber-HMAC SHA-256.
- `apps/wa-engine` — Layanan koneksi sesi WhatsApp berbasis **Go (`go.mau.fi/whatsmeow`)** dengan penyimpanan kunci kriptografi SQLite (WAL mode) terisolasi per perangkat (~5–12 MB RAM per nomor aktif).
- `deploy/` — Skrip instalasi otomatis `install-wa-engine.sh`, unit Systemd `wa-engine.service` (dengan guardrail memori), dan konfigurasi Supervisor worker Laravel.
- `docs/` — Dokumentasi arsitektur ([architecture-plan.md](docs/architecture-plan.md)) dan panduan lengkap deployment ke server ([panduan-integrasi-server-cloudpanel.md](docs/panduan-integrasi-server-cloudpanel.md)).

## Panduan Deployment ke Server CloudPanel
Ikuti langkah demi langkah pada dokumen [docs/panduan-integrasi-server-cloudpanel.md](docs/panduan-integrasi-server-cloudpanel.md).
