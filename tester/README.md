# WhatsApp Gateway - Native PHP Tester & Sandbox

Aplikasi web pengujian WhatsApp Gateway berbasis **PHP Native murni** tanpa dependensi framework external (`composer` tidak diwajibkan). Dibuat untuk menguji seluruh fitur REST API v1 WhatsApp Gateway secara interaktif.

---

## 🚀 Fitur Pengujian yang Tersedia

1. **Info Perangkat & Status Live**: Menampilkan nomor pengirim, nama push WhatsApp, baterai, dan status koneksi real-time.
2. **Kirim Pesan Teks**:
   - Mendukung jeda delay anti-ban (`delay_seconds`).
   - Simulasi status mengetik (`typing`).
   - Otomatis normalisasi format nomor (misal `0812...` menjadi `62812...`).
3. **Kirim Media & Berkas**:
   - Kirim via **URL Media Publik** (gambar, PDF, video, audio).
   - Unggah langsung **File Lokal** dari komputer.
   - Disertai pesan teks pengiring (caption).
4. **Cek Nomor Terdaftar WhatsApp**:
   - Memvalidasi hingga 100 nomor sekaligus.
   - Menampilkan status terdaftar dan JID WhatsApp.
5. **Riwayat & Live Tracking Pesan**:
   - Memantau status pengiriman berurutan: `pending` → `sent` → `delivered` → `read` / `failed`.
6. **Webhook Live Inspector**:
   - Endpoint bawaan `webhook.php` untuk menangkap event pesan masuk (inbound) dan delivery receipt secara langsung.
7. **Live JSON Inspector**:
   - Menampilkan respon JSON mentah, HTTP status code, dan latency waktu request (ms).

---

## 📂 Struktur Berkas

```text
tester/
├── index.php          # Antarmuka Dashboard Tester (Tailwind CSS, Inter Font, Responsive)
├── client.php         # Kelas Library PHP Native (cURL wrapper untuk REST API v1)
├── api.php            # Handler AJAX request dari browser ke Gateway
├── webhook.php        # Receiver endpoint untuk menerima notifikasi pesan masuk
├── webhook_logs.json  # Penyimpanan sementara payload webhook
└── README.md          # Dokumentasi teknis
```

---

## 💻 Cara Menjalankan

### Cara 1: Menjalankan di Lokal Komputer (Paling Praktis)

Cukup buka terminal di folder project ini:

```bash
cd tester
php -S localhost:8080
```

Lalu buka browser Anda ke:
👉 **`http://localhost:8080`**

---

### Cara 2: Menjalankan di Server CloudPanel (Subdomain Terpisah)

Jika ingin diakses publik (misalnya di `test-wa.yodi.my.id`):
1. Buat site baru di CloudPanel tipe **PHP Site** dengan nama `test-wa.yodi.my.id`.
2. Arahkan Root Directory ke: `test-wa.yodi.my.id/tester`.
3. Salin folder `tester` ke lokasi tersebut.

---

## 🔑 Cara Penggunaan

1. Buka dashboard WhatsApp Gateway Anda di **`https://wa.yodi.my.id/app`**.
2. Masuk ke menu **WhatsApp Devices**, lalu salin **API Token** perangkat Anda (berawalan `wag_dev_...`).
3. Buka website tester ini, klik tab **⚙️ Token**:
   - **Base API URL:** `https://wa.yodi.my.id`
   - **Device API Token:** Tempelkan token perangkat Anda.
   - Klik **Simpan & Uji Koneksi**.
4. Indikator di pojok kanan atas akan langsung menyala **Hijau (Online)** dengan nama perangkat Anda.
5. Anda bisa langsung mencoba mengirim pesan teks, berkas media, atau mengecek nomor WhatsApp!
