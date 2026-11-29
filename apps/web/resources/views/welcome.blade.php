<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'WA Gateway') }} — WhatsApp Multi-Device API Gateway</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="border-b border-slate-800/80 bg-slate-950/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-400 font-bold ring-1 ring-emerald-500/30">WA</span>
                <span class="text-lg font-semibold tracking-tight">{{ config('app.name', 'WA Gateway') }}</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="/app" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400 transition">
                    Masuk Dashboard
                </a>
                @if ($registrationEnabled)
                    <a href="/app/register" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:border-slate-500 transition">
                        Daftar Akun
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-20">
        <div class="grid gap-12 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-medium text-emerald-300">
                    REST API v1 &bull; Multi-Device Engine &bull; Real-Time Delivery Status
                </div>
                <h1 class="text-4xl font-extrabold tracking-tight text-white sm:text-5xl leading-tight">
                    Otomatisasi Notifikasi &amp; Integrasi WhatsApp API dalam Hitungan Menit.
                </h1>
                <p class="text-lg text-slate-400 leading-relaxed">
                    Hubungkan nomor WhatsApp operasional via Scan QR atau Pairing Code, kelola buku kontak, pantau status pengiriman (<span class="text-slate-200">Queued &rarr; Sent &rarr; Delivered &rarr; Read</span>), dan terima balasan secara real-time melalui Webhook ber-HMAC.
                </p>
                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="/app" class="rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 transition">
                        Buka Panel Operasional &rarr;
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-slate-800 bg-slate-900/90 p-5 shadow-2xl">
                    <div class="mb-3 flex items-center justify-between text-xs text-slate-400">
                        <span>POST /api/v1/messages</span>
                        <span class="text-emerald-400 font-mono">202 Accepted</span>
                    </div>
                    <pre class="overflow-x-auto text-xs leading-relaxed text-slate-200"><code>{
  "to": "081234567890",
  "type": "text",
  "text": "Halo! Pesanan #INV-2026 telah dikirim.",
  "options": { "typing": true },
  "metadata": { "order_id": "INV-2026" }
}</code></pre>
                </div>
            </div>
        </div>

        @if ($registrationEnabled && $publicPlans->isNotEmpty())
            <section class="mt-24">
                <h2 class="text-center text-2xl font-bold text-white">Pilihan Paket Langganan</h2>
                <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($publicPlans as $plan)
                        <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-6 flex flex-col justify-between">
                            <div>
                                <h3 class="text-lg font-bold text-white">{{ $plan->name }}</h3>
                                <p class="mt-1 text-sm text-slate-400">{{ $plan->description }}</p>
                                <div class="mt-5 text-3xl font-extrabold text-emerald-400">
                                    Rp {{ number_format($plan->price_monthly, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-slate-400">/ bulan</span>
                                </div>
                                <ul class="mt-6 space-y-2 text-sm text-slate-300">
                                    <li>&check; Maks. {{ $plan->max_devices ?? 'Unlimited' }} Perangkat WA</li>
                                    <li>&check; {{ $plan->monthly_message_limit ? number_format($plan->monthly_message_limit, 0, ',', '.') : 'Unlimited' }} Pesan / Bulan</li>
                                    <li>&check; Webhook Real-time &amp; Validasi Nomor</li>
                                </ul>
                            </div>
                            <a href="/app/register" class="mt-8 block rounded-xl bg-slate-800 py-2.5 text-center text-sm font-semibold text-white hover:bg-emerald-500 hover:text-slate-950 transition">
                                Pilih Paket
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</body>
</html>
