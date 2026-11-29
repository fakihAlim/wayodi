<?php
session_start();
$baseUrl = $_SESSION['wa_base_url'] ?? 'https://wa.yodi.my.id';
$apiToken = $_SESSION['wa_api_token'] ?? '';
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Gateway Tester & Sandbox</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        wa: {
                            50: '#f0fdf4',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            dark: '#075e54',
                            teal: '#128c7e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
</head>
<body class="h-full flex flex-col font-sans antialiased text-sm">

    <!-- Top Navigation Bar -->
    <header class="bg-slate-800/90 backdrop-blur border-b border-slate-700/80 sticky top-0 z-50 px-4 py-3">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white shadow-lg shadow-emerald-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-base font-bold text-white flex items-center gap-2">
                        WhatsApp Gateway Tester
                        <span class="text-[11px] font-medium bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 px-2 py-0.5 rounded-full">PHP Native v1.0</span>
                    </h1>
                    <p class="text-xs text-slate-400">REST API v1 Sandbox & Simulation Suite</p>
                </div>
            </div>

            <!-- Device Connection Live Status -->
            <div class="flex items-center gap-4">
                <div id="deviceBadge" class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-900/80 border border-slate-700 text-xs">
                    <span id="deviceIndicator" class="w-2.5 h-2.5 rounded-full bg-slate-500 animate-pulse"></span>
                    <span id="deviceText" class="text-slate-400">Memeriksa Device...</span>
                </div>

                <button onclick="switchTab('tab-settings')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs font-medium transition">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    API Config
                </button>
            </div>
        </div>
    </header>

    <!-- Main Workspace Layout -->
    <div class="flex-1 max-w-7xl w-full mx-auto p-4 flex flex-col lg:flex-row gap-5">

        <!-- Left Column: Tabs Navigation & Action Forms -->
        <div class="lg:w-7/12 flex flex-col gap-4">

            <!-- Tab Buttons -->
            <div class="flex flex-wrap gap-1.5 p-1 bg-slate-800/80 rounded-xl border border-slate-700/80 text-xs">
                <button onclick="switchTab('tab-text')" id="btn-tab-text" class="tab-btn active px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 bg-emerald-600 text-white shadow">
                    💬 Pesan Teks
                </button>
                <button onclick="switchTab('tab-media')" id="btn-tab-media" class="tab-btn px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    📎 Media & Dokumen
                </button>
                <button onclick="switchTab('tab-broadcast')" id="btn-tab-broadcast" class="tab-btn px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    📢 Broadcast Massal
                </button>
                <button onclick="switchTab('tab-check')" id="btn-tab-check" class="tab-btn px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    🔍 Cek Nomor WA
                </button>
                <button onclick="switchTab('tab-logs')" id="btn-tab-logs" class="tab-btn px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    📋 Riwayat Pesan
                </button>
                <button onclick="switchTab('tab-webhook')" id="btn-tab-webhook" class="tab-btn px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    ⚡ Webhook Live
                </button>
                <button onclick="switchTab('tab-settings')" id="btn-tab-settings" class="tab-btn px-3.5 py-2 rounded-lg font-medium transition flex items-center gap-1.5 text-slate-300 hover:text-white hover:bg-slate-700/50">
                    ⚙️ Token
                </button>
            </div>

            <!-- Tab Content 1: Kirim Pesan Teks -->
            <div id="tab-text" class="tab-pane bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-white">Kirim Pesan WhatsApp (Teks)</h2>
                    <p class="text-xs text-slate-400">Kirim pesan teks langsung atau jadwalkan dengan delay anti-ban.</p>
                </div>

                <form id="formSendText" onsubmit="handleSendText(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Nomor WhatsApp Tujuan *</label>
                        <input type="text" name="to" required placeholder="Contoh: 08123456789 atau 628123456789"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition">
                        <span class="text-[11px] text-slate-400 mt-1 block">Otomatis dinormalisasi ke format internasional (misal 0812... → 62812...).</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Isi Pesan Teks *</label>
                        <textarea name="text" rows="4" required placeholder="Halo! Ini pesan tes dari WA Gateway native PHP..."
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Jeda Delay (Detik)</label>
                            <input type="number" name="delay_seconds" min="0" max="3600" value="0" placeholder="0"
                                class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500 transition">
                        </div>
                        <div class="flex items-center pt-5">
                            <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-300">
                                <input type="checkbox" name="typing" value="1" class="rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-0">
                                <span>Simulasi Status Mengetik (Typing)</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" id="btnSubmitText" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs shadow-lg shadow-emerald-600/30 transition flex items-center gap-2">
                            <span>Kirim Pesan Teks</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab Content 2: Kirim Media & Dokumen -->
            <div id="tab-media" class="tab-pane hidden bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-white">Kirim Media & Berkas (Gambar / Dokumen / Audio)</h2>
                    <p class="text-xs text-slate-400">Kirim lampiran via URL publik atau unggah file langsung dari komputer Anda.</p>
                </div>

                <form id="formSendMedia" onsubmit="handleSendMedia(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Nomor WhatsApp Tujuan *</label>
                        <input type="text" name="to" required placeholder="08123456789 atau 628123456789"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Tipe Media *</label>
                            <select name="type" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2.5 text-slate-100 focus:outline-none focus:border-emerald-500 transition">
                                <option value="image">Gambar (JPG, PNG, WebP)</option>
                                <option value="document">Dokumen (PDF, DOCX, XLSX, ZIP)</option>
                                <option value="audio">Audio (MP3, OGG, Voice)</option>
                                <option value="video">Video (MP4)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Pilihan Sumber Berkas</label>
                            <div class="flex items-center gap-4 text-xs pt-2">
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="media_source" value="url" checked onchange="toggleMediaSource()" class="text-emerald-500">
                                    <span>URL Berkas</span>
                                </label>
                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="media_source" value="upload" onchange="toggleMediaSource()" class="text-emerald-500">
                                    <span>Upload Lokal</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div id="mediaSourceUrl">
                        <label class="block text-xs font-semibold text-slate-300 mb-1">URL Media Publik *</label>
                        <input type="url" name="media_url" placeholder="https://example.com/brosur.pdf atau https://images.unsplash.com/..."
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition">
                    </div>

                    <div id="mediaSourceUpload" class="hidden">
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Pilih File dari Komputer *</label>
                        <input type="file" name="file"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Caption / Keterangan (Opsional)</label>
                        <textarea name="caption" rows="2" placeholder="Tuliskan keterangan pengiring media..."
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition"></textarea>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" id="btnSubmitMedia" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs shadow-lg shadow-emerald-600/30 transition flex items-center gap-2">
                            <span>Kirim Berkas Media</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab Content: Broadcast Massal (Pemisah Titik Koma & CSV) -->
            <div id="tab-broadcast" class="tab-pane hidden bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-white">Broadcast WhatsApp Massal</h2>
                    <p class="text-xs text-slate-400">Kirim pesan ke banyak nomor sekaligus menggunakan pemisah <b>titik koma (;)</b> atau unggah file CSV.</p>
                </div>

                <form id="formBroadcast" onsubmit="handleSendBroadcast(event)" class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-300">
                                Daftar Nomor Tujuan (Pemisah Titik Koma <code class="font-mono text-emerald-400 font-bold">;</code>, Koma, atau Enter)
                            </label>
                            <span id="broadcastCounterBadge" class="text-[11px] text-emerald-400 font-semibold bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded">
                                0 nomor terdeteksi
                            </span>
                        </div>
                        <textarea id="broadcastNumbersInput" name="raw_numbers" rows="4" oninput="updateBroadcastCounter()"
                            placeholder="Contoh: 081234567890; 081987654321; 6285712345678&#10;Atau dengan nama: Budi|081234567890; Siti|081987654321"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 font-mono text-xs focus:outline-none focus:border-emerald-500 transition"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Atau Upload File CSV / TXT</label>
                            <input type="file" name="csv_file" accept=".csv,.txt" onchange="handleCsvSelected(event)"
                                class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-1.5 text-slate-400 text-xs file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-[11px] file:font-semibold file:bg-slate-700 file:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1">Jeda Delay Antar Pesan (Anti-Ban)</label>
                            <div class="flex items-center gap-2">
                                <input type="number" name="delay_seconds" min="1" max="120" value="5"
                                    class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none focus:border-emerald-500 transition">
                                <span class="text-xs text-slate-400 whitespace-nowrap">detik/nomor</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-semibold text-slate-300">Template Pesan Broadcast *</label>
                            <span class="text-[11px] text-slate-400">Variabel: <code class="text-emerald-400 font-mono">{name}</code>, <code class="text-emerald-400 font-mono">{phone}</code></span>
                        </div>
                        <textarea name="text" rows="4" required placeholder="Halo {name}, dapatkan penawaran spesial hari ini! Hubungi kami untuk info lebih lanjut..."
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition"></textarea>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" id="btnSubmitBroadcast" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs shadow-lg shadow-emerald-600/30 transition flex items-center gap-2">
                            <span>🚀 Mulai Broadcast Massal</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </button>
                    </div>
                </form>

                <!-- Box Hasil Eksekusi Broadcast -->
                <div id="broadcastResultContainer" class="mt-4 hidden p-4 bg-slate-900/90 rounded-xl border border-slate-700">
                    <div id="broadcastResultSummary" class="text-xs text-slate-200 font-medium mb-2"></div>
                    <div id="broadcastResultTable" class="max-h-48 overflow-y-auto text-xs font-mono"></div>
                </div>
            </div>

            <!-- Tab Content 3: Cek Nomor WhatsApp -->
            <div id="tab-check" class="tab-pane hidden bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-white">Validasi Nomor Terdaftar di WhatsApp</h2>
                    <p class="text-xs text-slate-400">Verifikasi apakah satu atau banyak nomor HP aktif di server WhatsApp.</p>
                </div>

                <form id="formCheckNumbers" onsubmit="handleCheckNumbers(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Daftar Nomor Telepon *</label>
                        <textarea name="numbers" rows="5" required placeholder="08123456789&#10;08198765432&#10;6285712345678"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 placeholder-slate-500 font-mono text-xs focus:outline-none focus:border-emerald-500 transition"></textarea>
                        <span class="text-[11px] text-slate-400 mt-1 block">Pisahkan dengan baris baru (Enter) atau tanda koma (maksimal 100 nomor per request).</span>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" id="btnSubmitCheck" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs shadow-lg shadow-emerald-600/30 transition flex items-center gap-2">
                            <span>Cek Nomor WhatsApp</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </button>
                    </div>
                </form>

                <!-- Container Hasil Cek Nomor -->
                <div id="checkResultsContainer" class="mt-5 hidden">
                    <h3 class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Hasil Verifikasi:</h3>
                    <div id="checkResultsTable" class="overflow-x-auto rounded-lg border border-slate-700"></div>
                </div>
            </div>

            <!-- Tab Content 4: Riwayat & Status Pesan -->
            <div id="tab-logs" class="tab-pane hidden bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-semibold text-white">Riwayat Pesan Terkirim</h2>
                        <p class="text-xs text-slate-400">Pantau status antrean pesan: Pending → Sent → Delivered → Read.</p>
                    </div>
                    <button onclick="loadMessages()" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs font-medium transition flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Refresh
                    </button>
                </div>

                <div class="flex gap-2 mb-3">
                    <select id="filterStatus" onchange="loadMessages()" class="bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-slate-300">
                        <option value="">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="sent">Sent</option>
                        <option value="delivered">Delivered</option>
                        <option value="read">Read</option>
                        <option value="failed">Failed</option>
                    </select>
                    <input type="text" id="filterTo" onkeyup="if(event.key==='Enter') loadMessages()" placeholder="Filter nomor tujuan..."
                        class="flex-1 bg-slate-900 border border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-200 placeholder-slate-500">
                </div>

                <div id="messagesTableContainer" class="overflow-x-auto rounded-lg border border-slate-700 min-h-[200px] flex items-center justify-center text-xs text-slate-400">
                    Memuat data pesan...
                </div>
            </div>

            <!-- Tab Content 5: Webhook Live Inspector -->
            <div id="tab-webhook" class="tab-pane hidden bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-base font-semibold text-white">Webhook Live Inspector</h2>
                        <p class="text-xs text-slate-400">Menangkap pesan masuk dan event status dari WA Gateway secara real-time.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button onclick="clearWebhookLogs()" class="px-2.5 py-1.5 rounded-lg bg-red-900/40 hover:bg-red-800/60 text-red-300 border border-red-700/50 text-xs transition">
                            Hapus Log
                        </button>
                        <button onclick="loadWebhookLogs()" class="px-2.5 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs transition">
                            Refresh
                        </button>
                    </div>
                </div>

                <div class="p-3 bg-slate-900/80 rounded-xl border border-slate-700/80 mb-4 text-xs">
                    <span class="text-slate-400">URL Webhook Anda untuk dipasang di Dashboard Device:</span>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <code id="webhookUrlDisplay" class="font-mono text-emerald-400 select-all font-semibold">...</code>
                        <button onclick="copyWebhookUrl()" class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-[11px] rounded text-slate-300">Salin</button>
                    </div>
                </div>

                <div id="webhookLogsContainer" class="space-y-2 max-h-[400px] overflow-y-auto">
                    <div class="text-center py-8 text-xs text-slate-500">Belum ada payload webhook yang diterima.</div>
                </div>
            </div>

            <!-- Tab Content 6: Pengaturan API & Token -->
            <div id="tab-settings" class="tab-pane hidden bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-white">Pengaturan Koneksi API Gateway</h2>
                    <p class="text-xs text-slate-400">Masukkan Device API Token yang Anda dapatkan dari dashboard WhatsApp Gateway.</p>
                </div>

                <form id="formSettings" onsubmit="handleSaveSettings(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Base API URL *</label>
                        <input type="url" name="base_url" required value="<?php echo htmlspecialchars($baseUrl); ?>" placeholder="https://wa.yodi.my.id"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 focus:outline-none focus:border-emerald-500 font-mono text-xs transition">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Device API Token (Bearer Token) *</label>
                        <input type="text" name="api_token" required value="<?php echo htmlspecialchars($apiToken); ?>" placeholder="wag_dev_xxxxxxxxxxxxxxxxxxxxxxxx"
                            class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3.5 py-2.5 text-slate-100 focus:outline-none focus:border-emerald-500 font-mono text-xs transition">
                        <div class="mt-1.5 text-[11px] text-slate-400 space-y-1">
                            <p>💡 <b>Cara mendapatkan Token:</b></p>
                            <p>1. Buka dashboard <a href="https://wa.yodi.my.id/app" target="_blank" class="text-emerald-400 underline">wa.yodi.my.id/app</a></p>
                            <p>2. Masuk ke menu <b>WhatsApp Devices</b></p>
                            <p>3. Di baris perangkat Anda, salin token yang diawali dengan <code class="text-slate-300 font-mono">wag_dev_...</code></p>
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs shadow-lg shadow-emerald-600/30 transition">
                            Simpan & Uji Koneksi
                        </button>
                    </div>
                </form>
            </div>

        </div>

        <!-- Right Column: Live API Response & Inspector -->
        <div class="lg:w-5/12 flex flex-col gap-4">
            <div class="bg-slate-800/60 rounded-2xl border border-slate-700/80 p-5 shadow-xl flex flex-col h-full min-h-[450px]">
                <div class="flex items-center justify-between pb-3 border-b border-slate-700/70 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <h3 class="text-xs font-bold text-slate-200 uppercase tracking-wider">Live API Response</h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <span id="responseStatusBadge" class="hidden px-2 py-0.5 rounded text-[11px] font-mono font-bold">200 OK</span>
                        <button onclick="clearResponse()" class="text-[11px] text-slate-400 hover:text-slate-200">Clear</button>
                    </div>
                </div>

                <!-- Info Endpoint yang Sedang Dipanggil -->
                <div id="endpointBadge" class="hidden mb-2 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 font-mono text-[11px] text-slate-300 flex items-center justify-between">
                    <span id="endpointMethod" class="font-bold text-emerald-400">POST</span>
                    <span id="endpointUrl" class="truncate max-w-[220px] text-slate-400">/api/v1/messages</span>
                    <span id="endpointDuration" class="text-slate-500">120ms</span>
                </div>

                <!-- Output JSON Area -->
                <div class="flex-1 bg-slate-950 rounded-xl p-3.5 border border-slate-800 overflow-auto font-mono text-xs text-emerald-400 select-all" id="jsonOutput">
                    <span class="text-slate-600">// Respon JSON dari WhatsApp Gateway API akan muncul di sini...</span>
                </div>
            </div>
        </div>

    </div>

    <!-- JavaScript Application Logic -->
    <script>
        // Init Webhook Display URL
        const currentLoc = window.location.href.split('?')[0];
        const webhookUrl = currentLoc.substring(0, currentLoc.lastIndexOf('/') + 1) + 'webhook.php';
        document.getElementById('webhookUrlDisplay').textContent = webhookUrl;

        function copyWebhookUrl() {
            navigator.clipboard.writeText(webhookUrl);
            alert('URL Webhook berhasil disalin: ' + webhookUrl);
        }

        // Tab Switching
        function switchTab(tabId) {
            document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('bg-emerald-600', 'text-white', 'shadow');
                el.classList.add('text-slate-300');
            });

            document.getElementById(tabId).classList.remove('hidden');
            const btn = document.getElementById('btn-' + tabId);
            if (btn) {
                btn.classList.add('bg-emerald-600', 'text-white', 'shadow');
                btn.classList.remove('text-slate-300');
            }

            if (tabId === 'tab-logs') {
                loadMessages();
            } else if (tabId === 'tab-webhook') {
                loadWebhookLogs();
            }
        }

        function toggleMediaSource() {
            const val = document.querySelector('input[name="media_source"]:checked').value;
            if (val === 'upload') {
                document.getElementById('mediaSourceUpload').classList.remove('hidden');
                document.getElementById('mediaSourceUrl').classList.add('hidden');
            } else {
                document.getElementById('mediaSourceUpload').classList.add('hidden');
                document.getElementById('mediaSourceUrl').classList.remove('hidden');
            }
        }

        function renderJson(data, method = 'POST', path = '', statusCode = 200, durationMs = 0) {
            document.getElementById('endpointBadge').classList.remove('hidden');
            document.getElementById('endpointMethod').textContent = method;
            document.getElementById('endpointUrl').textContent = path;
            document.getElementById('endpointDuration').textContent = durationMs + 'ms';

            const badge = document.getElementById('responseStatusBadge');
            badge.classList.remove('hidden', 'bg-emerald-500/20', 'text-emerald-400', 'bg-red-500/20', 'text-red-400');
            if (statusCode >= 200 && statusCode < 300) {
                badge.classList.add('bg-emerald-500/20', 'text-emerald-400');
                badge.textContent = statusCode + ' OK';
            } else {
                badge.classList.add('bg-red-500/20', 'text-red-400');
                badge.textContent = statusCode + ' ERROR';
            }

            document.getElementById('jsonOutput').textContent = JSON.stringify(data, null, 2);
        }

        function clearResponse() {
            document.getElementById('endpointBadge').classList.add('hidden');
            document.getElementById('responseStatusBadge').classList.add('hidden');
            document.getElementById('jsonOutput').innerHTML = '<span class="text-slate-600">// Output dibersihkan...</span>';
        }

        // Cek Status Perangkat (Auto-check saat halaman dibuka)
        async function checkDeviceStatus() {
            try {
                const res = await fetch('api.php?action=get_device');
                const data = await res.json();
                const badge = document.getElementById('deviceIndicator');
                const text = document.getElementById('deviceText');

                if (data.success && data.data) {
                    const dev = data.data;
                    if (dev.status === 'connected') {
                        badge.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500';
                        text.innerHTML = `<span class="text-emerald-400 font-semibold">${dev.name}</span> (${dev.phone_number || 'Online'})`;
                    } else {
                        badge.className = 'w-2.5 h-2.5 rounded-full bg-yellow-500';
                        text.innerHTML = `<span class="text-yellow-400">${dev.name}</span> (${dev.status})`;
                    }
                } else {
                    badge.className = 'w-2.5 h-2.5 rounded-full bg-red-500';
                    text.innerHTML = `<span class="text-red-400">Device Offline / Token Belum Diset</span>`;
                }
            } catch (err) {
                document.getElementById('deviceIndicator').className = 'w-2.5 h-2.5 rounded-full bg-red-500';
                document.getElementById('deviceText').textContent = 'Koneksi Gagal';
            }
        }

        // Kirim Pesan Teks
        async function handleSendText(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitText');
            btn.disabled = true;
            btn.innerHTML = 'Mengirim...';

            const form = new FormData(e.target);
            form.append('action', 'send_text');

            const start = performance.now();
            try {
                const res = await fetch('api.php', { method: 'POST', body: form });
                const data = await res.json();
                const duration = Math.round(performance.now() - start);
                renderJson(data, 'POST', '/api/v1/messages', res.status, duration);
                if (data.success) {
                    alert('✅ Pesan berhasil dijadwalkan ke antrean WhatsApp!');
                } else {
                    alert('⚠️ Pengiriman gagal: ' + (data.error?.message || 'Error'));
                }
            } catch (err) {
                renderJson({ error: err.message }, 'POST', '/api/v1/messages', 500, 0);
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Kirim Pesan Teks';
            }
        }

        // Kirim Media
        async function handleSendMedia(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitMedia');
            btn.disabled = true;
            btn.innerHTML = 'Mengunggah & Mengirim...';

            const form = new FormData(e.target);
            form.append('action', 'send_media');

            const start = performance.now();
            try {
                const res = await fetch('api.php', { method: 'POST', body: form });
                const data = await res.json();
                const duration = Math.round(performance.now() - start);
                renderJson(data, 'POST', '/api/v1/messages (Media)', res.status, duration);
                if (data.success) {
                    alert('✅ Berkas media berhasil dikirim ke antrean WhatsApp!');
                } else {
                    alert('⚠️ Gagal mengirim media: ' + (data.error?.message || 'Error'));
                }
            } catch (err) {
                renderJson({ error: err.message }, 'POST', '/api/v1/messages', 500, 0);
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Kirim Berkas Media';
            }
        }

        // Cek Nomor WhatsApp
        async function handleCheckNumbers(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitCheck');
            btn.disabled = true;
            btn.innerHTML = 'Memvalidasi...';

            const form = new FormData(e.target);
            form.append('action', 'check_numbers');

            const start = performance.now();
            try {
                const res = await fetch('api.php', { method: 'POST', body: form });
                const data = await res.json();
                const duration = Math.round(performance.now() - start);
                renderJson(data, 'POST', '/api/v1/numbers/check', res.status, duration);

                if (data.success && data.data) {
                    const container = document.getElementById('checkResultsContainer');
                    const tableBox = document.getElementById('checkResultsTable');
                    container.classList.remove('hidden');

                    let html = `<table class="w-full text-left text-xs">
                        <thead class="bg-slate-900/90 text-slate-300 border-b border-slate-700">
                            <tr>
                                <th class="p-2.5">Input</th>
                                <th class="p-2.5">Normalisasi</th>
                                <th class="p-2.5">Status WA</th>
                                <th class="p-2.5">JID Server</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">`;

                    data.data.forEach(item => {
                        const isReg = item.is_registered;
                        html += `<tr>
                            <td class="p-2.5 font-mono text-slate-300">${item.input}</td>
                            <td class="p-2.5 font-mono text-slate-400">${item.normalized || '-'}</td>
                            <td class="p-2.5">
                                ${isReg 
                                    ? '<span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400 font-semibold border border-emerald-500/30">Terdaftar</span>'
                                    : '<span class="px-2 py-0.5 rounded bg-red-500/20 text-red-400 font-semibold border border-red-500/30">Tidak Terdaftar</span>'
                                }
                            </td>
                            <td class="p-2.5 font-mono text-slate-500 text-[11px]">${item.jid || '-'}</td>
                        </tr>`;
                    });

                    html += `</tbody></table>`;
                    tableBox.innerHTML = html;
                }
            } catch (err) {
                renderJson({ error: err.message }, 'POST', '/api/v1/numbers/check', 500, 0);
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Cek Nomor WhatsApp';
            }
        }

        // Ambil Riwayat Pesan
        async function loadMessages() {
            const container = document.getElementById('messagesTableContainer');
            container.innerHTML = '<div class="p-4 text-center text-slate-400">Memuat riwayat pesan...</div>';

            const form = new FormData();
            form.append('action', 'get_messages');
            form.append('status', document.getElementById('filterStatus').value);
            form.append('to', document.getElementById('filterTo').value);

            try {
                const res = await fetch('api.php', { method: 'POST', body: form });
                const data = await res.json();
                renderJson(data, 'GET', '/api/v1/messages', res.status, 50);

                if (data.success && data.data && data.data.length > 0) {
                    let html = `<table class="w-full text-left text-xs">
                        <thead class="bg-slate-900/90 text-slate-300 border-b border-slate-700">
                            <tr>
                                <th class="p-2.5">Waktu</th>
                                <th class="p-2.5">Tujuan</th>
                                <th class="p-2.5">Tipe</th>
                                <th class="p-2.5">Pesan</th>
                                <th class="p-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">`;

                    data.data.forEach(m => {
                        let badgeColor = 'bg-slate-700 text-slate-300';
                        if (m.status === 'delivered') badgeColor = 'bg-blue-500/20 text-blue-400 border border-blue-500/30';
                        if (m.status === 'read') badgeColor = 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                        if (m.status === 'sent') badgeColor = 'bg-teal-500/20 text-teal-400 border border-teal-500/30';
                        if (m.status === 'failed') badgeColor = 'bg-red-500/20 text-red-400 border border-red-500/30';

                        html += `<tr>
                            <td class="p-2.5 text-slate-400 whitespace-nowrap">${m.created_at || '-'}</td>
                            <td class="p-2.5 font-mono text-slate-200">${m.to}</td>
                            <td class="p-2.5 uppercase font-bold text-[10px] text-slate-400">${m.type}</td>
                            <td class="p-2.5 text-slate-300 max-w-[200px] truncate">${m.text || m.media_url || '-'}</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded text-[11px] font-semibold ${badgeColor}">${m.status}</span></td>
                        </tr>`;
                    });

                    html += `</tbody></table>`;
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="p-8 text-center text-slate-500">Tidak ada riwayat pesan ditemukan.</div>';
                }
            } catch (err) {
                container.innerHTML = '<div class="p-4 text-center text-red-400">Gagal memuat pesan. Pastikan token sudah valid.</div>';
            }
        }

        // Webhook Live Inspector
        async function loadWebhookLogs() {
            const container = document.getElementById('webhookLogsContainer');
            try {
                const res = await fetch('api.php?action=get_webhook_logs');
                const data = await res.json();
                if (data.success && data.data && data.data.length > 0) {
                    let html = '';
                    data.data.forEach(item => {
                        html += `<div class="p-3 bg-slate-900 rounded-xl border border-slate-800 text-xs">
                            <div class="flex items-center justify-between text-slate-400 pb-1.5 border-b border-slate-800 mb-2">
                                <span class="font-mono text-emerald-400 font-semibold">${item.headers['x-event-type'] || 'incoming_event'}</span>
                                <span class="text-[11px]">${item.received_at}</span>
                            </div>
                            <pre class="bg-slate-950 p-2 rounded text-[11px] text-slate-300 font-mono overflow-x-auto">${JSON.stringify(item.payload, null, 2)}</pre>
                        </div>`;
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="text-center py-8 text-xs text-slate-500">Belum ada payload webhook yang diterima.</div>';
                }
            } catch (err) {
                container.innerHTML = '<div class="text-center py-4 text-xs text-red-400">Gagal membaca log webhook.</div>';
            }
        }

        async function clearWebhookLogs() {
            if (!confirm('Apakah Anda yakin ingin menghapus semua log webhook simulasi?')) return;
            await fetch('api.php?action=clear_webhook_logs');
            loadWebhookLogs();
        }

        // Simpan Konfigurasi Token & URL
        async function handleSaveSettings(e) {
            e.preventDefault();
            const form = new FormData(e.target);
            form.append('action', 'save_config');

            try {
                const res = await fetch('api.php', { method: 'POST', body: form });
                const data = await res.json();
                renderJson(data, 'POST', 'local_settings', res.status, 10);
                alert('✅ Pengaturan berhasil disimpan!');
                checkDeviceStatus();
                switchTab('tab-text');
            } catch (err) {
                alert('Gagal menyimpan pengaturan.');
            }
        }

        // Broadcast Massal Helper & Handlers
        function updateBroadcastCounter() {
            const raw = document.getElementById('broadcastNumbersInput').value;
            const tokens = raw.split(/[;,\r\n]+/);
            let count = 0;
            const seen = {};
            tokens.forEach(t => {
                let clean = t.split('|')[1] || t;
                clean = clean.replace(/[^0-9]/g, '');
                if (clean.length >= 7 && !seen[clean]) {
                    seen[clean] = true;
                    count++;
                }
            });
            document.getElementById('broadcastCounterBadge').textContent = `${count} nomor terdeteksi`;
        }

        function handleCsvSelected(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function(evt) {
                const text = evt.target.result;
                const lines = text.split(/[\r\n]+/);
                const numbers = [];
                lines.forEach((line, idx) => {
                    if (!line.trim()) return;
                    let cols = line.split(/[;,]/);
                    let first = cols[0].trim().toLowerCase();
                    if (idx === 0 && ['phone', 'nomor', 'no_hp', 'telepon', 'whatsapp', 'wa', 'number'].includes(first)) return;
                    let phone = (cols[0] || '').replace(/[^0-9]/g, '');
                    let name = cols[1] ? cols[1].trim() : '';
                    if (phone.length >= 7) {
                        numbers.push(name ? `${name}|${phone}` : phone);
                    }
                });
                if (numbers.length > 0) {
                    const input = document.getElementById('broadcastNumbersInput');
                    input.value = numbers.join('; ');
                    updateBroadcastCounter();
                    alert(`✅ ${numbers.length} nomor dari berkas ${file.name} berhasil dimuat ke kotak nomor!`);
                }
            };
            reader.readAsText(file);
        }

        async function handleSendBroadcast(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitBroadcast');
            btn.disabled = true;
            btn.innerHTML = '⏳ Menjadwalkan Broadcast...';

            const form = new FormData(e.target);
            form.append('action', 'send_broadcast');

            const start = performance.now();
            try {
                const res = await fetch('api.php', { method: 'POST', body: form });
                const data = await res.json();
                const duration = Math.round(performance.now() - start);
                renderJson(data, 'POST', '/api/v1/messages (Broadcast)', res.status, duration);

                if (data.success && data.summary) {
                    const sum = data.summary;
                    const container = document.getElementById('broadcastResultContainer');
                    const summaryBox = document.getElementById('broadcastResultSummary');
                    const tableBox = document.getElementById('broadcastResultTable');
                    container.classList.remove('hidden');

                    summaryBox.innerHTML = `✅ <b>Broadcast Berhasil Dijadwalkan!</b> ${sum.queued_successfully} dari ${sum.total_detected} nomor berhasil masuk antrean anti-ban (Jeda: ${sum.interval_seconds} detik/pesan). ${sum.duplicates_removed} nomor duplikat dibersihkan.`;

                    let html = '<div class="space-y-1">';
                    data.data.forEach(item => {
                        html += `<div class="flex items-center justify-between py-1 border-b border-slate-800">
                            <span>${item.name} (${item.phone})</span>
                            <span class="${item.status === 'queued' ? 'text-emerald-400' : 'text-red-400'} font-semibold">
                                ${item.status === 'queued' ? 'Antre (Jeda ' + item.delay_seconds + 's)' : 'Gagal: ' + item.error}
                            </span>
                        </div>`;
                    });
                    html += '</div>';
                    tableBox.innerHTML = html;

                    alert(`🎉 Sukses! ${sum.queued_successfully} pesan broadcast berhasil dijadwalkan ke antrean WhatsApp!`);
                } else {
                    alert('⚠️ Gagal: ' + (data.error?.message || 'Terjadi kesalahan sistem'));
                }
            } catch (err) {
                renderJson({ error: err.message }, 'POST', '/api/v1/messages (Broadcast)', 500, 0);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '🚀 Mulai Broadcast Massal';
            }
        }

        // Jalankan pemeriksaan status awal
        checkDeviceStatus();
    </script>
</body>
</html>
