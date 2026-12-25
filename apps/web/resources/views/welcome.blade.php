<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Rimtek Whatsapp API</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    :root {
      --bg: #f8fafb;
      --surface: #ffffff;
      --surface-soft: #f2f6f8;
      --border: #e3eaee;
      --border-strong: #ccd7de;
      --ink: #0f1c24;
      --ink-secondary: #4e626f;
      --ink-muted: #728592;
      --accent: #0e7490;
      --accent-hover: #0b5d73;
      --accent-soft: #e2f2f6;
      --accent-ink: #0b5a70;
      --code-bg: #0f1a21;
      --code-ink: #d9e8f0;
      --code-muted: #7891a0;
      --chrome-bg: #0c1a22;
      --chrome-border: rgba(255, 255, 255, 0.14);
      --chrome-ink: #ffffff;
      --chrome-muted: #c7d9e4;
      --shadow: 0 20px 50px -24px rgba(15, 28, 36, 0.16);
    }

    html.dark {
      --bg: #0b1115;
      --surface: #121c22;
      --surface-soft: #18252d;
      --border: #20303a;
      --border-strong: #2d424f;
      --ink: #ebf2f6;
      --ink-secondary: #a4b7c2;
      --ink-muted: #768d9b;
      --accent: #22a6c7;
      --accent-hover: #36badb;
      --accent-soft: rgba(34, 166, 199, 0.15);
      --accent-ink: #7ed9f0;
      --code-bg: #091014;
      --code-ink: #dfedf5;
      --code-muted: #6c8594;
      --chrome-bg: #060b0e;
      --chrome-border: #223845;
      --chrome-ink: #f4f9fc;
      --chrome-muted: #b6ccd9;
      --shadow: 0 20px 50px -24px rgba(0, 0, 0, 0.65);
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    html, body {
      margin: 0;
      padding: 0;
      font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: var(--bg);
      color: var(--ink);
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    main {
      flex: 1;
    }

    a {
      color: inherit;
      text-decoration: none;
    }

    .container {
      width: 100%;
      max-width: 1060px;
      margin-inline: auto;
      padding-inline: 24px;
    }

    /* High-Contrast Header matching Footer */
    .header {
      position: sticky;
      top: 0;
      z-index: 40;
      height: 62px;
      display: flex;
      align-items: center;
      background: var(--chrome-bg);
      color: var(--chrome-ink);
      border-bottom: 2px solid var(--accent);
      transition: background 0.2s ease, border-color 0.2s ease;
    }

    html.dark .header {
      border-bottom: 1px solid var(--chrome-border);
    }

    .header-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      font-size: 0.96rem;
      font-weight: 800;
      letter-spacing: -0.02em;
      white-space: nowrap;
      color: var(--chrome-ink);
    }

    .brand-logo {
      width: 30px;
      height: 30px;
      flex-shrink: 0;
      display: block;
    }

    .nav {
      display: flex;
      align-items: center;
      gap: 24px;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--chrome-muted);
    }

    .nav a:hover {
      color: #7ed9f0;
    }

    .header-actions {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .header .btn-ghost {
      border-color: rgba(255, 255, 255, 0.22);
      color: var(--chrome-ink);
    }

    .header .btn-ghost:hover {
      border-color: #7ed9f0;
      color: #7ed9f0;
    }

    .header .theme-btn {
      background: rgba(255, 255, 255, 0.06);
      border-color: rgba(255, 255, 255, 0.2);
      color: var(--chrome-muted);
    }

    .header .theme-btn:hover {
      border-color: #7ed9f0;
      color: #7ed9f0;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 8px 16px;
      border-radius: 9999px;
      font-size: 0.83rem;
      font-weight: 700;
      border: 1px solid transparent;
      cursor: pointer;
      white-space: nowrap;
      transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .btn-primary {
      background: var(--accent);
      color: #ffffff;
    }

    .btn-primary:hover {
      background: var(--accent-hover);
    }

    .btn-ghost {
      background: transparent;
      border-color: var(--border-strong);
      color: var(--ink);
    }

    .btn-ghost:hover {
      border-color: var(--accent);
      color: var(--accent-ink);
    }

    .btn-lg {
      padding: 11px 22px;
      font-size: 0.88rem;
    }

    .theme-btn {
      width: 34px;
      height: 34px;
      border-radius: 9999px;
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--ink-secondary);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }

    .theme-btn:hover {
      border-color: var(--accent);
      color: var(--accent-ink);
    }

    /* Hero */
    .hero {
      padding: 72px 0 62px;
      display: grid;
      grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
      gap: 44px;
      align-items: center;
    }

    .kicker {
      display: inline-block;
      font-size: 0.74rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: var(--accent-ink);
      background: var(--accent-soft);
      padding: 5px 12px;
      border-radius: 9999px;
      margin-bottom: 18px;
    }

    .hero h1 {
      margin: 0 0 14px;
      font-size: clamp(2.1rem, 4vw, 3.1rem);
      font-weight: 800;
      line-height: 1.1;
      letter-spacing: -0.035em;
    }

    .hero p {
      margin: 0 0 26px;
      font-size: 1.02rem;
      color: var(--ink-secondary);
      max-width: 440px;
      line-height: 1.65;
    }

    .hero-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    /* Minimal API Card */
    .api-card {
      background: var(--code-bg);
      border-radius: 16px;
      border: 1px solid rgba(255, 255, 255, 0.08);
      overflow: hidden;
      box-shadow: var(--shadow);
    }

    .api-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 11px 16px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      font-family: "JetBrains Mono", monospace;
      font-size: 0.72rem;
      color: var(--code-muted);
    }

    .copy-btn {
      background: transparent;
      border: 1px solid rgba(255, 255, 255, 0.14);
      color: var(--code-ink);
      border-radius: 9999px;
      padding: 3px 10px;
      font-family: "Plus Jakarta Sans", sans-serif;
      font-size: 0.7rem;
      font-weight: 600;
      cursor: pointer;
    }

    .copy-btn:hover {
      border-color: #7ed9f0;
      color: #7ed9f0;
    }

    .api-body {
      margin: 0;
      padding: 18px 20px;
      font-family: "JetBrains Mono", monospace;
      font-size: 0.78rem;
      line-height: 1.75;
      color: var(--code-ink);
      overflow-x: auto;
    }

    .tok-k { color: #7ed9f0; }
    .tok-s { color: #86efac; }
    .tok-n { color: #fcd34d; }

    /* Section */
    .section {
      padding: 46px 0 54px;
      border-top: 1px solid var(--border);
    }

    .section-title {
      margin: 0 0 22px;
      font-size: 1.25rem;
      font-weight: 800;
      letter-spacing: -0.02em;
    }

    /* Compact 6-card grid */
    .grid-3 {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px;
    }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 18px 20px;
      transition: border-color 0.15s ease, transform 0.15s ease;
    }

    .card:hover {
      border-color: var(--border-strong);
      transform: translateY(-2px);
    }

    .card-icon {
      width: 34px;
      height: 34px;
      border-radius: 9px;
      background: var(--accent-soft);
      color: var(--accent-ink);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 12px;
    }

    .card h3 {
      margin: 0 0 4px;
      font-size: 0.94rem;
      font-weight: 700;
      letter-spacing: -0.01em;
    }

    .card p {
      margin: 0;
      font-size: 0.83rem;
      color: var(--ink-secondary);
      line-height: 1.5;
    }

    .disclaimer {
      margin: 22px 0 0;
      font-size: 0.8rem;
      color: var(--ink-muted);
      line-height: 1.6;
    }

    /* Balanced High-Contrast Footer */
    .footer {
      background: var(--chrome-bg);
      color: var(--chrome-ink);
      border-top: 2px solid var(--accent);
      padding: 36px 0 22px;
      transition: background 0.2s ease, border-color 0.2s ease;
    }

    html.dark .footer {
      border-top: 1px solid var(--chrome-border);
    }

    .footer .brand {
      color: var(--chrome-ink);
    }

    .footer-top {
      display: grid;
      grid-template-columns: minmax(0, 1.5fr) minmax(0, 0.7fr) minmax(0, 0.7fr);
      gap: 28px;
      padding-bottom: 24px;
      border-bottom: 1px solid var(--chrome-border);
    }

    .footer-desc {
      margin: 12px 0 0;
      font-size: 0.83rem;
      color: #c2d4df;
      max-width: 380px;
      line-height: 1.6;
    }

    .footer-col h4 {
      margin: 0 0 10px;
      font-size: 0.76rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: #ffffff;
    }

    .footer-col ul {
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 7px;
      font-size: 0.84rem;
      color: #c7d9e4;
    }

    .footer-col a:hover {
      color: #7ed9f0;
    }

    .footer-bottom {
      padding-top: 16px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      font-size: 0.79rem;
      color: #9bb3c2;
    }

    @media (max-width: 900px) {
      .hero {
        grid-template-columns: 1fr;
        padding: 44px 0 40px;
        gap: 28px;
      }
      .grid-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 620px) {
      .nav {
        display: none;
      }
      .grid-3,
      .footer-top {
        grid-template-columns: 1fr;
      }
      .btn-ghost.hide-sm {
        display: none;
      }
    }
  </style>
</head>
<body>
  <header class="header">
    <div class="container header-inner">
      <a href="{{ url('/') }}" class="brand">
        <img src="{{ asset('favicon.svg') }}" alt="Rimtek Whatsapp API" class="brand-logo" width="30" height="30" />
        <span>Rimtek Whatsapp API</span>
      </a>

      <nav class="nav" aria-label="Navigasi">
        <a href="#fitur">Fitur</a>
      </nav>

      <div class="header-actions">
        <button type="button" class="theme-btn" id="themeToggle" aria-label="Ubah tema">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" id="themeIcon">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
          </svg>
        </button>
        <a href="/app" class="btn btn-ghost hide-sm">Masuk</a>
        @if ($registrationEnabled)
          <a href="/app/register" class="btn btn-primary">Daftar</a>
        @endif
      </div>
    </div>
  </header>

  <main class="container">
    <!-- Hero -->
    <section class="hero">
      <div>
        <span class="kicker">Unofficial WhatsApp API</span>
        <h1>Rimtek Whatsapp API</h1>
        <p>Gateway WhatsApp multi-device untuk notifikasi REST API, Shared Inbox CS, dan broadcast terjadwal dalam satu panel ringan.</p>
        <div class="hero-actions">
          @if ($registrationEnabled)
            <a href="/app/register" class="btn btn-primary btn-lg">Daftar Akun</a>
            <a href="/app" class="btn btn-ghost btn-lg">Masuk Dashboard</a>
          @else
            <a href="/app" class="btn btn-primary btn-lg">Masuk Dashboard</a>
          @endif
        </div>
      </div>

      <div class="api-card">
        <div class="api-head">
          <span>POST /api/v1/messages</span>
          <button type="button" class="copy-btn" id="copyBtn">Salin</button>
        </div>
        <pre class="api-body" id="codeSnippet"><code>{
  <span class="tok-k">"to"</span>: <span class="tok-s">"081234567890"</span>,
  <span class="tok-k">"type"</span>: <span class="tok-s">"text"</span>,
  <span class="tok-k">"text"</span>: <span class="tok-s">"Halo, pesanan Anda sudah dikirim."</span>,
  <span class="tok-k">"options"</span>: { <span class="tok-k">"typing"</span>: <span class="tok-n">true</span> }
}</code></pre>
      </div>
    </section>

    <!-- Features -->
    <section id="fitur" class="section">
      <h2 class="section-title">Fungsi Utama</h2>
      <div class="grid-3">
        <div class="card">
          <div class="card-icon" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><path d="M14 14h3v3h-3zM20 14v3M14 20h7"></path></svg>
          </div>
          <h3>Multi-Device</h3>
          <p>Tautkan nomor WhatsApp lewat Scan QR atau Pairing Code 8 digit.</p>
        </div>

        <div class="card">
          <div class="card-icon" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
          </div>
          <h3>REST API &amp; Webhook</h3>
          <p>Kirim teks atau media dan terima status real-time ber-HMAC.</p>
        </div>

        <div class="card">
          <div class="card-icon" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
          </div>
          <h3>Shared Inbox CS</h3>
          <p>Balas chat bersama tim dengan label, template, dan catatan internal.</p>
        </div>

        <div class="card">
          <div class="card-icon" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l18-5v12L3 14v-3z"></path><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path></svg>
          </div>
          <h3>Broadcast Anti-Ban</h3>
          <p>Kirim massal terjadwal dengan jeda acak dan auto opt-out.</p>
        </div>

        <div class="card">
          <div class="card-icon" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
          </div>
          <h3>Autoreply &amp; Sheets</h3>
          <p>Balas kata kunci otomatis dari aturan lokal atau Google Sheets.</p>
        </div>

        <div class="card">
          <div class="card-icon" aria-hidden="true">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
          </div>
          <h3>Grup &amp; Buku Kontak</h3>
          <p>Kelola grup, validasi nomor aktif, impor CSV, dan sinkronisasi kontak.</p>
        </div>
      </div>

      <p class="disclaimer">
        <strong>Catatan:</strong> Rimtek Whatsapp API adalah layanan <strong>unofficial WhatsApp API</strong> dan tidak berafiliasi dengan WhatsApp Inc. atau Meta Platforms. Pendaftaran akun baru akan diverifikasi oleh Super Admin sebelum aktif.
      </p>
    </section>
  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-top">
        <div>
          <a href="{{ url('/') }}" class="brand">
            <img src="{{ asset('favicon.svg') }}" alt="Rimtek Whatsapp API" class="brand-logo" width="30" height="30" />
            <span>Rimtek Whatsapp API</span>
          </a>
          <p class="footer-desc">
            Layanan unofficial WhatsApp API Gateway untuk notifikasi otomatis, integrasi REST API, dan komunikasi tim CS.
          </p>
        </div>

        <div class="footer-col">
          <h4>Menu</h4>
          <ul>
            <li><a href="{{ url('/') }}">Beranda</a></li>
            <li><a href="#fitur">Fungsi Utama</a></li>
          </ul>
        </div>

        <div class="footer-col">
          <h4>Akses</h4>
          <ul>
            <li><a href="/app">Masuk Dashboard</a></li>
            @if ($registrationEnabled)
              <li><a href="/app/register">Daftar Akun</a></li>
            @endif
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; 2026 Rimtek Whatsapp API &bull; wa.yodi.my.id</span>
        <span>Unofficial WhatsApp API Gateway</span>
      </div>
    </div>
  </footer>

  <script>
    (function () {
      const root = document.documentElement;
      const toggle = document.getElementById('themeToggle');
      const icon = document.getElementById('themeIcon');

      function apply(mode) {
        const dark = mode === 'dark';
        root.classList.toggle('dark', dark);
        icon.innerHTML = dark
          ? '<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>'
          : '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>';
      }

      const saved = localStorage.getItem('rimtek-theme');
      if (saved) apply(saved);

      toggle.addEventListener('click', function () {
        const next = root.classList.contains('dark') ? 'light' : 'dark';
        localStorage.setItem('rimtek-theme', next);
        apply(next);
      });

      document.getElementById('copyBtn').addEventListener('click', function () {
        if (!navigator.clipboard) return;
        const text = document.getElementById('codeSnippet').innerText.trim();
        const btn = this;
        navigator.clipboard.writeText(text).then(function () {
          btn.textContent = 'Tersalin';
          setTimeout(function () { btn.textContent = 'Salin'; }, 1400);
        });
      });
    })();
  </script>
</body>
</html>
