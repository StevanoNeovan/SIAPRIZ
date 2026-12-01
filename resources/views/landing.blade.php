<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIAPRIZ — Sistem Informasi Akuntansi Penjualan Multi-Marketplace</title>
    <meta name="description" content="SIAPRIZ menyatukan laporan penjualan Shopee, Tokopedia, dan Lazada ke dalam satu pembukuan dan dashboard untuk UKM. Cukup unggah file laporan.">
    <link rel="icon" type="image/png" href="{{ asset('images/icon-siapriz.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>document.documentElement.classList.add('js');</script>
    <style>
        :root {
            /* Brand — diambil dari logo SIAPRIZ */
            --navy-950: #0A1433;
            --navy-900: #0F1D47;
            --navy-800: #1E3A8A;
            --navy-700: #1E40AF;
            --navy-100: #E0E7FF;
            --navy-50:  #EEF2FF;
            --pink-500: #FF2D8D;
            --pink-600: #D6106E;
            --pink-400: #FF5CA8;
            --pink-100: #FFD6EA;
            --pink-50:  #FFF0F7;
            --sky-400:  #3BA4F5;

            /* Netral */
            --ink:     #0F172A;
            --muted:   #475569;
            --subtle:  #64748B;
            --line:    #E2E8F0;
            --line-2:  #CBD5E1;
            --surface: #F8FAFC;
            --white:   #FFFFFF;

            /* Di atas latar gelap */
            --on-dark:        #FFFFFF;
            --on-dark-muted:  rgba(255, 255, 255, 0.74);
            --on-dark-line:   rgba(255, 255, 255, 0.14);
            --on-dark-fill:   rgba(255, 255, 255, 0.06);
            --grid-line:      rgba(255, 255, 255, 0.05);
            --glow:           rgba(255, 45, 141, 0.16);
            --shadow-frame:   0 40px 80px -24px rgba(10, 20, 51, 0.45);
            --shadow-card:    0 1px 2px rgba(15, 23, 42, 0.04);

            --font: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 20px;
            --nav-h: 72px;
            --gutter: clamp(16px, 4vw, 32px);
            --section-y: clamp(72px, 10vw, 128px);
            --ease: cubic-bezier(0.2, 0.7, 0.2, 1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }

        body {
            font-family: var(--font);
            font-size: 1.0625rem;
            line-height: 1.6;
            color: var(--ink);
            background: var(--white);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        img, svg { display: block; max-width: 100%; }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; color: inherit; background: none; border: 0; cursor: pointer; }
        ul, ol { list-style: none; }
        h1, h2, h3, h4 { line-height: 1.15; letter-spacing: -0.025em; font-weight: 700; text-wrap: balance; }
        p { text-wrap: pretty; }

        :focus-visible { outline: 2px solid var(--pink-500); outline-offset: 3px; border-radius: 4px; }

        .container { width: 100%; max-width: 1200px; margin-inline: auto; padding-inline: var(--gutter); }
        section[id] { scroll-margin-top: calc(var(--nav-h) + 16px); }

        .i { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.75; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
        .i-sm { width: 16px; height: 16px; }

        .skip-link {
            position: absolute; left: 16px; top: -100px; z-index: 200;
            background: var(--white); color: var(--ink); padding: 10px 16px; border-radius: var(--radius-sm);
        }
        .skip-link:focus { top: 12px; }

        /* ---------- Tombol ---------- */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 48px; padding: 0 22px;
            border-radius: 10px; font-size: 1rem; font-weight: 600; line-height: 1;
            border: 1px solid transparent;
            transition: background-color 150ms var(--ease), border-color 150ms var(--ease), color 150ms var(--ease), transform 150ms var(--ease);
            white-space: nowrap;
        }
        .btn:active { transform: translateY(1px); }
        .btn-primary { background: var(--pink-500); color: var(--navy-950); }
        .btn-primary:hover { background: var(--pink-400); }
        .btn-ghost-dark { color: var(--on-dark); border-color: var(--on-dark-line); }
        .btn-ghost-dark:hover { background: var(--on-dark-fill); border-color: var(--on-dark-muted); }
        .btn-sm { min-height: 44px; padding: 0 18px; font-size: 0.9375rem; }

        /* ---------- Navigasi ---------- */
        .site-header {
            position: fixed; inset: 0 0 auto 0; z-index: 100;
            height: var(--nav-h);
            border-bottom: 1px solid transparent;
            transition: background-color 200ms var(--ease), border-color 200ms var(--ease);
        }
        .site-header.is-solid { background: var(--white); border-color: var(--line); }
        .nav { height: 100%; display: flex; align-items: center; gap: 32px; }
        .brand { position: relative; display: block; height: 36px; width: 136px; flex-shrink: 0; }
        .brand img { position: absolute; inset: 0; height: 36px; width: auto; transition: opacity 200ms var(--ease); }
        .brand .logo-color { opacity: 0; }
        .is-solid .brand .logo-white { opacity: 0; }
        .is-solid .brand .logo-color { opacity: 1; }

        .nav-links { display: flex; gap: 4px; margin-inline: auto; }
        .nav-links a {
            display: inline-flex; align-items: center; min-height: 44px; padding: 0 14px;
            font-size: 0.9375rem; font-weight: 500; color: var(--on-dark-muted);
            border-radius: var(--radius-sm); transition: color 150ms var(--ease);
        }
        .nav-links a:hover { color: var(--on-dark); }
        .is-solid .nav-links a { color: var(--muted); }
        .is-solid .nav-links a:hover { color: var(--ink); }

        .nav-actions { display: flex; align-items: center; gap: 8px; }
        .nav-login {
            display: inline-flex; align-items: center; min-height: 44px; padding: 0 14px;
            font-size: 0.9375rem; font-weight: 600; color: var(--on-dark); transition: color 150ms var(--ease);
        }
        .is-solid .nav-login { color: var(--ink); }
        .nav-login:hover { color: var(--pink-500); }
        .is-solid .nav-login:hover { color: var(--pink-600); }

        .nav-toggle {
            display: none; width: 44px; height: 44px; align-items: center; justify-content: center;
            border-radius: var(--radius-sm); color: var(--on-dark);
        }
        .is-solid .nav-toggle { color: var(--ink); }
        .nav-toggle .i-close { display: none; }
        .nav-toggle[aria-expanded="true"] .i-open { display: none; }
        .nav-toggle[aria-expanded="true"] .i-close { display: block; }

        .mobile-menu {
            display: none; position: absolute; top: var(--nav-h); left: 0; right: 0;
            background: var(--white); border-bottom: 1px solid var(--line);
            padding: 8px var(--gutter) 20px;
        }
        .mobile-menu.is-open { display: block; }
        .mobile-menu a:not(.btn) {
            display: flex; align-items: center; min-height: 48px;
            font-weight: 500; color: var(--ink); border-bottom: 1px solid var(--line);
        }
        .mobile-menu .mobile-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
        .mobile-menu .btn-outline { border-color: var(--line-2); color: var(--ink); }

        /* ---------- Hero ---------- */
        .hero {
            position: relative; isolation: isolate; overflow: hidden;
            padding-top: calc(var(--nav-h) + clamp(56px, 9vw, 104px));
            color: var(--on-dark);
            background: linear-gradient(to bottom,
                var(--navy-950) 0,
                var(--navy-950) calc(100% - 380px),
                var(--white) calc(100% - 60px));
        }
        .hero::before {
            content: ''; position: absolute; inset: 0; z-index: -1;
            background-image:
                linear-gradient(var(--grid-line) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid-line) 1px, transparent 1px);
            background-size: 64px 64px;
            -webkit-mask-image: radial-gradient(ellipse 70% 50% at 50% 20%, #000 20%, transparent 75%);
                    mask-image: radial-gradient(ellipse 70% 50% at 50% 20%, #000 20%, transparent 75%);
        }
        .hero-copy { text-align: center; max-width: 1080px; margin-inline: auto; }
        .eyebrow-dark { font-size: 0.9375rem; font-weight: 500; color: var(--on-dark-muted); margin-bottom: 20px; }
        .hero h1 {
            font-size: clamp(2.5rem, 6.4vw, 4.75rem);
            line-height: 1.04; letter-spacing: -0.035em; font-weight: 700;
        }
        .hero h1 em { font-style: normal; color: var(--pink-500); }
        .hero-sub {
            max-width: 600px; margin: 24px auto 0;
            font-size: clamp(1.0625rem, 1.6vw, 1.1875rem); color: var(--on-dark-muted);
        }
        .hero-cta { display: flex; justify-content: center; flex-wrap: wrap; gap: 12px; margin-top: 36px; }

        /* ---------- Mock dashboard ---------- */
        .hero-visual { position: relative; margin-top: clamp(56px, 8vw, 88px); }
        .hero-visual::before {
            content: ''; position: absolute; z-index: -1; left: 50%; top: -60px;
            width: min(900px, 90%); height: 420px; transform: translateX(-50%);
            background: radial-gradient(closest-side, var(--glow), transparent);
        }
        .mock-frame {
            position: relative; max-width: 1120px; margin-inline: auto;
            max-height: clamp(320px, 52vw, 640px); overflow: hidden;
            padding: 10px; border-radius: var(--radius-lg) var(--radius-lg) 0 0;
            background: var(--on-dark-fill); border: 1px solid var(--on-dark-line); border-bottom: 0;
            box-shadow: var(--shadow-frame);
        }
        .mock-frame::after {
            content: ''; position: absolute; inset: auto 0 0 0; height: 40%; pointer-events: none;
            background: linear-gradient(to bottom, rgba(255,255,255,0), var(--white) 92%);
        }
        .mock-frame img {
            display: block; width: 100%; height: auto;
            border-radius: var(--radius) var(--radius) 0 0;
            background: var(--surface);
        }

        /* ---------- Strip marketplace ---------- */
        .channels { padding: 40px 0 8px; text-align: center; }
        .channels p { color: var(--subtle); font-size: 0.9375rem; font-weight: 500; }
        .channel-list { display: flex; justify-content: center; flex-wrap: wrap; gap: 16px clamp(40px, 8vw, 96px); margin-top: 20px; }
        .channel-list li { font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 800; letter-spacing: -0.03em; color: var(--subtle); }

        /* ---------- Section umum ---------- */
        .section { padding-block: var(--section-y); }
        .section-surface { background: var(--surface); }
        .kicker { display: block; font-size: 0.875rem; font-weight: 700; color: var(--pink-600); margin-bottom: 14px; }
        .h2 { font-size: clamp(1.875rem, 3.6vw, 2.875rem); }
        .lead { margin-top: 18px; font-size: 1.125rem; color: var(--muted); max-width: 60ch; }
        .section-head { max-width: 760px; margin-bottom: clamp(48px, 7vw, 72px); }

        /* Masalah */
        .problem { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: clamp(40px, 7vw, 96px); align-items: start; }
        .problem-list li { display: grid; grid-template-columns: 40px 1fr; gap: 16px; padding: 22px 0; border-top: 1px solid var(--line); }
        .problem-list li:last-child { border-bottom: 1px solid var(--line); }
        .problem-list .num { font-size: 0.875rem; font-weight: 600; color: var(--subtle); font-variant-numeric: tabular-nums; padding-top: 2px; }
        .problem-list h3 { font-size: 1.125rem; letter-spacing: -0.015em; }
        .problem-list p { color: var(--muted); margin-top: 4px; }
        .problem-close { margin-top: 28px; font-size: 1.1875rem; font-weight: 600; letter-spacing: -0.01em; }
        .problem-close span { color: var(--pink-600); }

        /* Fitur */
        .feature-rows { display: grid; gap: clamp(72px, 10vw, 120px); }
        .feature-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); gap: clamp(40px, 6vw, 88px); align-items: center; }
        .feature-row:nth-child(even) .feature-text { order: 2; }
        .feature-text h3 { font-size: clamp(1.5rem, 2.6vw, 2rem); }
        .feature-text > p { margin-top: 16px; color: var(--muted); max-width: 52ch; }
        .checks { margin-top: 24px; display: grid; gap: 12px; }
        .checks li { display: flex; gap: 12px; align-items: flex-start; color: var(--ink); font-size: 1rem; }
        .checks .i { color: var(--pink-600); margin-top: 3px; }

        .panel {
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-lg);
            padding: clamp(20px, 3.5vw, 36px);
        }
        .ui-card { background: var(--white); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow-card); }

        /* Visual: unggah */
        .dropzone {
            border: 1.5px dashed var(--line-2); border-radius: var(--radius); padding: 24px; text-align: center;
            background: var(--white); color: var(--muted); font-size: 0.9375rem;
        }
        .dropzone .i { margin: 0 auto 10px; color: var(--navy-700); width: 24px; height: 24px; }
        .dropzone b { color: var(--ink); font-weight: 600; }
        .dropzone small { display: block; margin-top: 4px; color: var(--subtle); font-size: 0.8125rem; }
        .files { margin-top: 14px; display: grid; gap: 10px; }
        .file { display: grid; grid-template-columns: 36px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 12px 14px; }
        .file > div { min-width: 0; }
        .file-ic { width: 36px; height: 36px; border-radius: var(--radius-sm); background: var(--navy-50); color: var(--navy-700); display: grid; place-items: center; }
        .file-name { font-size: 0.9375rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .file-meta { font-size: 0.8125rem; color: var(--subtle); }
        .progress { height: 4px; background: var(--line); border-radius: 999px; margin-top: 8px; overflow: hidden; }
        .progress span { display: block; height: 100%; width: 64%; background: var(--pink-500); border-radius: inherit; }
        .status { font-size: 0.8125rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .status-done { color: var(--navy-700); }
        .status-run { color: var(--pink-600); }
        .status-wait { color: var(--subtle); }

        /* Visual: perbandingan */
        .compare { padding: 20px; }
        .compare-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .compare-head h4 { font-size: 1rem; letter-spacing: -0.01em; }
        .seg { display: inline-flex; padding: 3px; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-sm); font-size: 0.8125rem; font-weight: 600; }
        .seg span { padding: 5px 10px; border-radius: 6px; color: var(--subtle); }
        .seg .on { background: var(--white); color: var(--ink); box-shadow: var(--shadow-card); }
        .bars { margin-top: 22px; display: grid; gap: 18px; }
        .bar-row-top { display: flex; justify-content: space-between; gap: 12px; font-size: 0.9375rem; font-variant-numeric: tabular-nums; }
        .bar-row-top span { color: var(--muted); }
        .bar-row-top b { font-weight: 600; }
        .bar-track { height: 10px; margin-top: 8px; background: var(--surface); border-radius: 999px; overflow: hidden; }
        .bar-track span { display: block; height: 100%; border-radius: inherit; }
        .fill-pink { background: var(--pink-500); }
        .fill-navy { background: var(--navy-700); }
        .fill-sky  { background: var(--sky-400); }
        .compare-foot { display: grid; grid-template-columns: repeat(3, 1fr); margin-top: 22px; border-top: 1px solid var(--line); padding-top: 16px; gap: 12px; }
        .compare-foot div span { display: block; font-size: 0.8125rem; color: var(--subtle); }
        .compare-foot div b { font-size: 1.0625rem; font-variant-numeric: tabular-nums; }

        /* Visual: laporan */
        .report { padding: 22px; }
        .report-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid var(--line); }
        .report-head h4 { font-size: 1rem; letter-spacing: -0.01em; }
        .report-head p { font-size: 0.8125rem; color: var(--subtle); margin-top: 2px; }
        .report-rows li { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--line); font-size: 0.9375rem; font-variant-numeric: tabular-nums; }
        .report-rows li span { color: var(--muted); }
        .report-rows li b { font-weight: 600; text-align: right; }
        .report-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 18px; flex-wrap: wrap; }
        .report-foot small { color: var(--subtle); font-size: 0.8125rem; }
        .btn-mini { display: inline-flex; align-items: center; gap: 8px; padding: 9px 14px; border-radius: var(--radius-sm); background: var(--navy-950); color: var(--on-dark); font-size: 0.875rem; font-weight: 600; }

        .minor-features { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: clamp(24px, 4vw, 48px); margin-top: clamp(72px, 10vw, 120px); padding-top: 48px; border-top: 1px solid var(--line); }
        .minor-features .i { color: var(--pink-600); width: 22px; height: 22px; }
        .minor-features h3 { font-size: 1.125rem; letter-spacing: -0.015em; margin-top: 16px; }
        .minor-features p { color: var(--muted); margin-top: 6px; font-size: 1rem; }

        /* Cara kerja */
        .steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 32px; counter-reset: step; }
        .step { position: relative; padding-top: 28px; border-top: 2px solid var(--line); }
        .step::before {
            content: ''; position: absolute; top: -2px; left: 0; width: 48px; height: 2px; background: var(--pink-500);
        }
        .step-num { font-size: 0.875rem; font-weight: 700; color: var(--pink-600); font-variant-numeric: tabular-nums; }
        .step h3 { font-size: 1.1875rem; letter-spacing: -0.015em; margin-top: 10px; }
        .step p { color: var(--muted); margin-top: 8px; font-size: 1rem; }

        /* Untuk siapa */
        .audience { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); border: 1px solid var(--line); border-radius: var(--radius-lg); overflow: hidden; }
        .audience li { padding: clamp(24px, 4vw, 40px); }
        .audience li:nth-child(odd) { border-right: 1px solid var(--line); }
        .audience li:nth-child(-n+2) { border-bottom: 1px solid var(--line); }
        .audience h3 { font-size: 1.25rem; letter-spacing: -0.015em; }
        .audience p { color: var(--muted); margin-top: 10px; }

        /* FAQ */
        .faq { display: grid; grid-template-columns: minmax(0, 4fr) minmax(0, 7fr); gap: clamp(40px, 7vw, 96px); align-items: start; }
        .faq-list details { border-top: 1px solid var(--line); }
        .faq-list details:last-child { border-bottom: 1px solid var(--line); }
        .faq-list summary {
            list-style: none; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 24px;
            min-height: 64px; padding: 18px 0; font-size: 1.0625rem; font-weight: 600; letter-spacing: -0.01em;
        }
        .faq-list summary::-webkit-details-marker { display: none; }
        .faq-list summary .i { color: var(--subtle); transition: transform 200ms var(--ease); }
        .faq-list details[open] summary .i { transform: rotate(180deg); }
        .faq-list summary:hover { color: var(--navy-700); }
        .faq-list .answer { padding: 0 48px 22px 0; color: var(--muted); }

        /* CTA */
        .cta {
            position: relative; isolation: isolate; overflow: hidden;
            background: var(--navy-950); color: var(--on-dark); border-radius: 24px;
            padding: clamp(48px, 8vw, 96px) var(--gutter); text-align: center;
        }
        .cta::before {
            content: ''; position: absolute; inset: 0; z-index: -1;
            background-image:
                linear-gradient(var(--grid-line) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid-line) 1px, transparent 1px);
            background-size: 64px 64px;
            -webkit-mask-image: radial-gradient(ellipse 60% 70% at 50% 100%, #000, transparent 75%);
                    mask-image: radial-gradient(ellipse 60% 70% at 50% 100%, #000, transparent 75%);
        }
        .cta h2 { font-size: clamp(1.875rem, 4vw, 3rem); max-width: 18ch; margin-inline: auto; }
        .cta p { color: var(--on-dark-muted); margin: 18px auto 0; max-width: 52ch; font-size: 1.125rem; }
        .cta .hero-cta { margin-top: 32px; }

        /* Footer */
        .site-footer { background: var(--navy-950); color: var(--on-dark-muted); margin-top: var(--section-y); padding: 64px 0 32px; font-size: 0.9375rem; }
        .footer-top { display: grid; grid-template-columns: minmax(0, 2fr) repeat(2, minmax(0, 1fr)); gap: 40px; }
        .footer-top img { height: 36px; width: auto; }
        .footer-top > div > p { margin-top: 16px; max-width: 36ch; }
        .footer-top h2 { font-size: 0.875rem; font-weight: 700; color: var(--on-dark); letter-spacing: 0; }
        .footer-top ul { margin-top: 12px; display: grid; gap: 2px; }
        .footer-top ul a { display: inline-flex; align-items: center; min-height: 36px; transition: color 150ms var(--ease); }
        .footer-top ul a:hover { color: var(--on-dark); }
        .footer-bottom { margin-top: 48px; padding-top: 24px; border-top: 1px solid var(--on-dark-line); font-size: 0.875rem; }

        /* ---------- Motion ---------- */
        .js .reveal { opacity: 0; transform: translateY(14px); transition: opacity 500ms var(--ease), transform 500ms var(--ease); }
        .js .reveal.is-visible { opacity: 1; transform: none; }
        .hero-visual .mock-frame { animation: rise 800ms var(--ease) 120ms both; }
        @keyframes rise { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: none; } }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { animation: none !important; transition: none !important; }
            .js .reveal { opacity: 1; transform: none; }
        }

        /* ---------- Responsif ---------- */
        @media (max-width: 1024px) {
            .nav-links { display: none; }
            .nav-actions { margin-left: auto; }
            .steps { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 48px; }
            .footer-top { grid-template-columns: 1fr 1fr; }
            .footer-top > div:first-child { grid-column: 1 / -1; }
        }

        @media (max-width: 860px) {
            .problem, .faq { grid-template-columns: minmax(0, 1fr); }
            .feature-row { grid-template-columns: minmax(0, 1fr); }
            .feature-row:nth-child(even) .feature-text { order: 0; }
            .minor-features { grid-template-columns: minmax(0, 1fr); }
        }

        @media (max-width: 640px) {
            .nav-actions { display: none; }
            .nav-toggle { display: inline-flex; margin-left: auto; }
            .hero-cta .btn { flex: 1 1 100%; }
            .steps { grid-template-columns: minmax(0, 1fr); }
            .audience { grid-template-columns: minmax(0, 1fr); }
            .audience li:nth-child(odd) { border-right: 0; }
            .audience li:not(:last-child) { border-bottom: 1px solid var(--line); }
            .compare-foot { grid-template-columns: 1fr 1fr; }
            .faq-list .answer { padding-right: 0; }
            .footer-top { grid-template-columns: minmax(0, 1fr); }
            .hero { background: linear-gradient(to bottom, var(--navy-950) 0, var(--navy-950) calc(100% - 140px), var(--white) 100%); }
            .mock-frame { padding: 6px; max-height: 340px; margin-right: calc(-1 * var(--gutter)); border-right: 0; border-top-right-radius: 0; }
            .mock-frame img { width: 170%; max-width: none; border-top-right-radius: 0; }
            .mock-frame::after { height: 25%; }
            .channel-list { gap: 12px 28px; }
            .channel-list li { font-size: 1.375rem; }
        }
    </style>
</head>
<body>
    <!-- Ikon (SVG sprite) -->
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
        <symbol id="i-upload" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></symbol>
        <symbol id="i-download" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
        <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></symbol>
        <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
        <symbol id="i-close" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
        <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
        <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
        <symbol id="i-ledger" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/></symbol>
        <symbol id="i-trend" viewBox="0 0 24 24"><path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/></symbol>
        <symbol id="i-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
        <symbol id="i-loader" viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-6.2-8.6"/></symbol>
        <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    </svg>

    <a class="skip-link" href="#konten">Lewati ke konten</a>

    <!-- Navigasi -->
    <header class="site-header" id="siteHeader">
        <nav class="container nav" aria-label="Navigasi utama">
            <a href="{{ route('landing') }}" class="brand" aria-label="SIAPRIZ, ke beranda">
                <img class="logo-white" src="{{ asset('images/logo-siapriz-white.png') }}" alt="" width="132" height="36">
                <img class="logo-color" src="{{ asset('images/logo-siapriz.png') }}" alt="" width="135" height="36">
            </a>

            <div class="nav-links">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#untuk-siapa">Untuk Siapa</a>
                <a href="#faq">FAQ</a>
            </div>

            <div class="nav-actions">
                <a href="{{ route('login') }}" class="nav-login">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Daftar</a>
            </div>

            <button class="nav-toggle" id="navToggle" type="button" aria-expanded="false" aria-controls="mobileMenu" aria-label="Buka menu">
                <svg class="i i-open" aria-hidden="true"><use href="#i-menu"/></svg>
                <svg class="i i-close" aria-hidden="true"><use href="#i-close"/></svg>
            </button>
        </nav>

        <div class="mobile-menu" id="mobileMenu">
            <a href="#fitur">Fitur</a>
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#untuk-siapa">Untuk Siapa</a>
            <a href="#faq">FAQ</a>
            <div class="mobile-actions">
                <a href="{{ route('login') }}" class="btn btn-outline">Masuk</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Daftar</a>
            </div>
        </div>
    </header>

    <main id="konten">
        <!-- Hero -->
        <section class="hero">
            <div class="container hero-copy">
                <p class="eyebrow-dark">Sistem Informasi Akuntansi Penjualan</p>
                <h1>Satu pembukuan untuk semua <em>marketplace</em> Anda</h1>
                <p class="hero-sub">
                    Kelola dan analisis penjualan Shopee, Tokopedia, dan Lazada dalam satu dashboard.
                    Cukup unggah file laporan, SIAPRIZ merapikan sisanya.
                </p>
                <div class="hero-cta">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        Daftar Sekarang
                        <svg class="i i-sm" aria-hidden="true"><use href="#i-arrow"/></svg>
                    </a>
                    <a href="#cara-kerja" class="btn btn-ghost-dark">Lihat cara kerja</a>
                </div>
            </div>

            <div class="container hero-visual">
                <div class="mock-frame">
                    <picture>
                        <source srcset="{{ asset('images/dashboard-siapriz.webp') }}" type="image/webp">
                        <img src="{{ asset('images/dashboard-siapriz.png') }}"
                             alt="Dashboard SIAPRIZ: filter periode, ringkasan total order, total pendapatan, total item terjual, rata-rata order, grafik tren penjualan harian, dan performa per marketplace."
                             width="1418" height="942" fetchpriority="high">
                    </picture>
                </div>
            </div>
        </section>

        <!-- Marketplace yang didukung -->
        <section class="channels" aria-labelledby="channels-title">
            <div class="container">
                <p id="channels-title">Membaca file laporan langsung dari</p>
                <ul class="channel-list">
                    <li>Shopee</li>
                    <li>Tokopedia</li>
                    <li>Lazada</li>
                </ul>
            </div>
        </section>

        <!-- Masalah -->
        <section class="section" id="masalah" aria-labelledby="masalah-title">
            <div class="container problem">
                <div class="reveal">
                    <span class="kicker">Masalahnya</span>
                    <h2 class="h2" id="masalah-title">Jualan di banyak marketplace, datanya tercecer di banyak file.</h2>
                    <p class="lead">Berjualan di beberapa kanal membuka lebih banyak pembeli. Tapi setiap kanal punya laporannya sendiri.</p>
                </div>
                <div class="reveal">
                    <ol class="problem-list">
                        <li>
                            <span class="num">01</span>
                            <div><h3>File tersebar</h3><p>Laporan Shopee, Tokopedia, dan Lazada diunduh terpisah dan menumpuk di folder.</p></div>
                        </li>
                        <li>
                            <span class="num">02</span>
                            <div><h3>Format berbeda-beda</h3><p>Nama kolom, status pesanan, dan cara penulisan angka tidak sama di setiap marketplace.</p></div>
                        </li>
                        <li>
                            <span class="num">03</span>
                            <div><h3>Sulit dibandingkan</h3><p>Tanpa format yang seragam, membandingkan kinerja antar toko dan antar periode jadi pekerjaan manual.</p></div>
                        </li>
                        <li>
                            <span class="num">04</span>
                            <div><h3>Memakan waktu</h3><p>Rekap di spreadsheet menyita waktu setiap akhir bulan, dan rawan salah hitung.</p></div>
                        </li>
                    </ol>
                    <p class="problem-close">Akhirnya keputusan bisnis diambil berdasarkan <span>feeling</span>, bukan data.</p>
                </div>
            </div>
        </section>

        <!-- Fitur -->
        <section class="section section-surface" id="fitur" aria-labelledby="fitur-title">
            <div class="container">
                <div class="section-head reveal">
                    <span class="kicker">Fitur</span>
                    <h2 class="h2" id="fitur-title">Dari file ekspor marketplace ke laporan yang siap dibaca.</h2>
                    <p class="lead">SIAPRIZ adalah sistem informasi akuntansi penjualan yang mengubah data transaksi dari berbagai marketplace menjadi pembukuan dan dashboard kinerja yang mudah dipahami.</p>
                </div>

                <div class="feature-rows">
                    <!-- 1. Unggah -->
                    <div class="feature-row">
                        <div class="feature-text reveal">
                            <h3>Unggah laporan dari tiga marketplace, tanpa template</h3>
                            <p>SIAPRIZ mengenali format file ekspor Shopee, Tokopedia, dan Lazada, lalu menyeragamkan kolom dan status pesanannya. Tidak perlu menyalin data ke spreadsheet lebih dulu.</p>
                            <ul class="checks">
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>File Excel XLSX dan XLS, hingga 10 MB per file</li>
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Status pesanan dipetakan ke standar yang sama</li>
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Baris yang dilewati dicatat di riwayat unggahan</li>
                            </ul>
                        </div>
                        <div class="panel reveal" aria-hidden="true">
                            <div class="dropzone">
                                <svg class="i"><use href="#i-upload"/></svg>
                                <b>Tarik file ke sini</b> atau pilih dari komputer
                                <small>XLSX atau XLS, maks. 10 MB</small>
                            </div>
                            <div class="files">
                                <div class="ui-card file">
                                    <span class="file-ic"><svg class="i"><use href="#i-file"/></svg></span>
                                    <div><div class="file-name">shopee_order_nov.xlsx</div><div class="file-meta">Shopee · 1.672 baris</div></div>
                                    <span class="status status-done"><svg class="i i-sm"><use href="#i-check"/></svg>Selesai</span>
                                </div>
                                <div class="ui-card file">
                                    <span class="file-ic"><svg class="i"><use href="#i-file"/></svg></span>
                                    <div><div class="file-name">tokopedia_penjualan_nov.xlsx</div><div class="progress"><span></span></div></div>
                                    <span class="status status-run"><svg class="i i-sm"><use href="#i-loader"/></svg>Diproses</span>
                                </div>
                                <div class="ui-card file">
                                    <span class="file-ic"><svg class="i"><use href="#i-file"/></svg></span>
                                    <div><div class="file-name">lazada_orders_nov.xls</div><div class="file-meta">Lazada · dalam antrean</div></div>
                                    <span class="status status-wait"><svg class="i i-sm"><use href="#i-clock"/></svg>Menunggu</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Bandingkan -->
                    <div class="feature-row">
                        <div class="feature-text reveal">
                            <h3>Bandingkan kinerja antar marketplace dan periode</h3>
                            <p>Pendapatan, jumlah order, item terjual, dan rata-rata nilai order tersaji dalam satu dashboard. Atur periode untuk melihat kanal mana yang paling menguntungkan.</p>
                            <ul class="checks">
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Ringkasan per marketplace dalam satu tabel</li>
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Filter rentang tanggal yang bebas</li>
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Tren penjualan harian untuk melihat pola</li>
                            </ul>
                        </div>
                        <div class="panel reveal" aria-hidden="true">
                            <div class="ui-card compare">
                                <div class="compare-head">
                                    <h4>Pendapatan per marketplace</h4>
                                    <div class="seg"><span class="on">Bulan ini</span><span>Bulan lalu</span></div>
                                </div>
                                <div class="bars">
                                    <div>
                                        <div class="bar-row-top"><span>Shopee</span><b>Rp 61,6 jt</b></div>
                                        <div class="bar-track"><span class="fill-pink" style="width: 100%"></span></div>
                                    </div>
                                    <div>
                                        <div class="bar-row-top"><span>Tokopedia</span><b>Rp 42,4 jt</b></div>
                                        <div class="bar-track"><span class="fill-navy" style="width: 69%"></span></div>
                                    </div>
                                    <div>
                                        <div class="bar-row-top"><span>Lazada</span><b>Rp 24,4 jt</b></div>
                                        <div class="bar-track"><span class="fill-sky" style="width: 40%"></span></div>
                                    </div>
                                </div>
                                <div class="compare-foot">
                                    <div><span>Total order</span><b>3.482</b></div>
                                    <div><span>Item terjual</span><b>5.917</b></div>
                                    <div><span>Rata-rata order</span><b>Rp 36.875</b></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Laporan -->
                    <div class="feature-row">
                        <div class="feature-text reveal">
                            <h3>Laporan dan infografis tanpa rekap manual</h3>
                            <p>Unduh laporan penjualan periodik langsung dari dashboard, atau buka infografis produk terlaris sebagai bahan rapat dan evaluasi strategi.</p>
                            <ul class="checks">
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Laporan mengikuti periode yang Anda pilih</li>
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Produk terlaris dan detail penjualannya</li>
                                <li><svg class="i" aria-hidden="true"><use href="#i-check"/></svg>Angka yang sama untuk seluruh tim</li>
                            </ul>
                        </div>
                        <div class="panel reveal" aria-hidden="true">
                            <div class="ui-card report">
                                <div class="report-head">
                                    <div>
                                        <h4>Laporan Penjualan</h4>
                                        <p>Periode 1 – 30 November 2026</p>
                                    </div>
                                    <svg class="i" style="color: var(--navy-700)"><use href="#i-file"/></svg>
                                </div>
                                <ul class="report-rows">
                                    <li><span>Total pendapatan</span><b>Rp 128.402.500</b></li>
                                    <li><span>Total order</span><b>3.482</b></li>
                                    <li><span>Marketplace teratas</span><b>Shopee</b></li>
                                    <li><span>Produk terlaris</span><b>Kemeja Linen Basic</b></li>
                                </ul>
                                <div class="report-foot">
                                    <small>Dibuat otomatis dari 3 unggahan</small>
                                    <span class="btn-mini"><svg class="i i-sm"><use href="#i-download"/></svg>Unduh Laporan</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="minor-features">
                    <div class="reveal">
                        <svg class="i" aria-hidden="true"><use href="#i-ledger"/></svg>
                        <h3>Pencatatan yang konsisten</h3>
                        <p>Setiap transaksi tersimpan dengan struktur yang sama, siap ditelusuri dan dianalisis kapan saja.</p>
                    </div>
                    <div class="reveal">
                        <svg class="i" aria-hidden="true"><use href="#i-trend"/></svg>
                        <h3>Tren dan produk terlaris</h3>
                        <p>Temukan pola penjualan dan produk yang paling laku untuk menentukan langkah berikutnya.</p>
                    </div>
                    <div class="reveal">
                        <svg class="i" aria-hidden="true"><use href="#i-users"/></svg>
                        <h3>Akses sesuai peran</h3>
                        <p>Administrator mengelola data dan unggahan, CEO memantau dashboard dan laporan.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Cara kerja -->
        <section class="section" id="cara-kerja" aria-labelledby="cara-title">
            <div class="container">
                <div class="section-head reveal">
                    <span class="kicker">Cara kerja</span>
                    <h2 class="h2" id="cara-title">Empat langkah, tanpa instalasi dan tanpa integrasi API.</h2>
                </div>
                <ol class="steps">
                    <li class="step reveal">
                        <span class="step-num">01</span>
                        <h3>Unduh laporan</h3>
                        <p>Ekspor laporan pesanan dari Seller Center Shopee, Tokopedia, atau Lazada.</p>
                    </li>
                    <li class="step reveal">
                        <span class="step-num">02</span>
                        <h3>Unggah ke SIAPRIZ</h3>
                        <p>Pilih file laporan dan unggah. Format setiap marketplace sudah dikenali sistem.</p>
                    </li>
                    <li class="step reveal">
                        <span class="step-num">03</span>
                        <h3>Diproses otomatis</h3>
                        <p>Data dibersihkan, diseragamkan, lalu dicatat ke pembukuan penjualan Anda.</p>
                    </li>
                    <li class="step reveal">
                        <span class="step-num">04</span>
                        <h3>Baca hasilnya</h3>
                        <p>Dashboard, infografis, dan laporan langsung terisi dengan data terbaru.</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Untuk siapa -->
        <section class="section section-surface" id="untuk-siapa" aria-labelledby="siapa-title">
            <div class="container">
                <div class="section-head reveal">
                    <span class="kicker">Untuk siapa</span>
                    <h2 class="h2" id="siapa-title">Dibangun untuk bisnis yang berjualan di banyak kanal.</h2>
                </div>
                <ul class="audience reveal">
                    <li>
                        <h3>UMKM &amp; brand lokal</h3>
                        <p>Bisnis kecil dan menengah yang berjualan online dan ingin memegang kendali atas data penjualannya sendiri.</p>
                    </li>
                    <li>
                        <h3>Seller multi-marketplace</h3>
                        <p>Penjual yang aktif di Shopee, Tokopedia, dan Lazada dan perlu melihat kinerja tokonya secara menyeluruh.</p>
                    </li>
                    <li>
                        <h3>Inkubator &amp; pendamping UMKM</h3>
                        <p>Lembaga yang mendampingi digitalisasi UMKM dan membutuhkan alat yang sederhana untuk dipakai binaannya.</p>
                    </li>
                    <li>
                        <h3>Program digitalisasi bisnis</h3>
                        <p>Program pemerintah maupun swasta yang mendorong transformasi digital UMKM Indonesia.</p>
                    </li>
                </ul>
            </div>
        </section>

        <!-- FAQ -->
        <section class="section" id="faq" aria-labelledby="faq-title">
            <div class="container faq">
                <div class="reveal">
                    <span class="kicker">FAQ</span>
                    <h2 class="h2" id="faq-title">Pertanyaan yang sering diajukan</h2>
                </div>
                <div class="faq-list reveal">
                    <details>
                        <summary>Marketplace apa saja yang didukung?<svg class="i" aria-hidden="true"><use href="#i-chevron"/></svg></summary>
                        <p class="answer">Saat ini SIAPRIZ membaca file laporan penjualan dari Shopee, Tokopedia, dan Lazada.</p>
                    </details>
                    <details>
                        <summary>Format file apa yang bisa diunggah?<svg class="i" aria-hidden="true"><use href="#i-chevron"/></svg></summary>
                        <p class="answer">File Excel berformat XLSX atau XLS dengan ukuran maksimal 10 MB per file, sesuai file ekspor dari masing-masing marketplace.</p>
                    </details>
                    <details>
                        <summary>Apakah saya perlu menghubungkan akun atau API marketplace?<svg class="i" aria-hidden="true"><use href="#i-chevron"/></svg></summary>
                        <p class="answer">Tidak. Anda cukup mengunduh laporan dari Seller Center lalu mengunggahnya ke SIAPRIZ. Tidak ada akses ke akun toko Anda.</p>
                    </details>
                    <details>
                        <summary>Siapa saja yang bisa mengakses data usaha saya?<svg class="i" aria-hidden="true"><use href="#i-chevron"/></svg></summary>
                        <p class="answer">Akses dibagi per peran. Administrator mengunggah dan mengelola data penjualan serta profil usaha, sedangkan CEO memantau dashboard, infografis, dan laporan.</p>
                    </details>
                    <details>
                        <summary>Apakah laporan bisa diunduh?<svg class="i" aria-hidden="true"><use href="#i-chevron"/></svg></summary>
                        <p class="answer">Bisa. Laporan penjualan untuk periode yang Anda pilih dapat diunduh langsung dari halaman dashboard.</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="container" aria-labelledby="cta-title">
            <div class="cta reveal">
                <h2 id="cta-title">Lihat seluruh penjualan Anda dalam satu tempat.</h2>
                <p>Daftarkan usaha Anda, unggah laporan pertama, dan dashboard langsung terisi.</p>
                <div class="hero-cta">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        Daftar Sekarang
                        <svg class="i i-sm" aria-hidden="true"><use href="#i-arrow"/></svg>
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-ghost-dark">Masuk</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-top">
                <div>
                    <img src="{{ asset('images/logo-siapriz-white.png') }}" alt="SIAPRIZ" width="132" height="36">
                    <p>Sistem informasi akuntansi penjualan untuk UKM yang berjualan di banyak marketplace.</p>
                </div>
                <div>
                    <h2>Produk</h2>
                    <ul>
                        <li><a href="#fitur">Fitur</a></li>
                        <li><a href="#cara-kerja">Cara Kerja</a></li>
                        <li><a href="#faq">FAQ</a></li>
                    </ul>
                </div>
                <div>
                    <h2>Akun</h2>
                    <ul>
                        <li><a href="{{ route('login') }}">Masuk</a></li>
                        <li><a href="{{ route('register') }}">Daftar</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">© {{ date('Y') }} SIAPRIZ. Hak cipta dilindungi.</div>
        </div>
    </footer>

    <script>
        (function () {
            var header = document.getElementById('siteHeader');
            var toggle = document.getElementById('navToggle');
            var menu = document.getElementById('mobileMenu');
            var menuOpen = false;

            function syncHeader() {
                header.classList.toggle('is-solid', menuOpen || window.scrollY > 24);
            }

            function setMenu(open) {
                menuOpen = open;
                menu.classList.toggle('is-open', open);
                toggle.setAttribute('aria-expanded', String(open));
                toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
                syncHeader();
            }

            toggle.addEventListener('click', function () { setMenu(!menuOpen); });
            menu.querySelectorAll('a').forEach(function (a) {
                a.addEventListener('click', function () { setMenu(false); });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && menuOpen) { setMenu(false); toggle.focus(); }
            });
            window.addEventListener('resize', function () { if (window.innerWidth > 640 && menuOpen) setMenu(false); });
            window.addEventListener('scroll', syncHeader, { passive: true });
            syncHeader();

            var items = document.querySelectorAll('.reveal');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduce || !('IntersectionObserver' in window)) {
                items.forEach(function (el) { el.classList.add('is-visible'); });
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
            items.forEach(function (el) { io.observe(el); });
        })();
    </script>
</body>
</html>
