<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>INDOMARET</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #faf9f5;
            --sidebar-bg: #f4f2ea;
            --card-bg: #ffffff;
            --border: #e8e6dc;
            --border-strong: #d6d3c4;
            --text-main: #29261b;
            --text-sub: #6f6d63;
            --accent: #c96442;
            --accent-hover: #b5573a;
            --accent-soft: #f4e9e2;
            --item-bg: #ffffff;
            --item-hover: #f5f4ee;
            --overlay-bg: rgba(41, 38, 27, 0.42);
            --shadow: 0 2px 8px rgba(41, 38, 27, 0.05), 0 8px 24px rgba(41, 38, 27, 0.04);
            --sidebar-shadow: 4px 0 24px rgba(41, 38, 27, 0.14);
            --sidebar-width: 290px;
            --header-height: 52px;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg-color: #262624;
                --sidebar-bg: #20201e;
                --card-bg: #30302e;
                --border: #3d3d3a;
                --border-strong: #52514d;
                --text-main: #f0eee6;
                --text-sub: #a8a69b;
                --accent: #d97757;
                --accent-hover: #e48a6b;
                --accent-soft: #3d332e;
                --item-bg: #30302e;
                --item-hover: #3a3a37;
                --overlay-bg: rgba(0, 0, 0, 0.62);
                --shadow: 0 2px 8px rgba(0, 0, 0, 0.2), 0 8px 24px rgba(0, 0, 0, 0.2);
                --sidebar-shadow: 4px 0 24px rgba(0, 0, 0, 0.45);
            }
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--bg-color);
            height: 100vh;
            height: 100dvh;
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
            overflow: hidden;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }

        /* HEADER */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background-color: var(--bg-color);
            border-bottom: 1px solid var(--border);
            display: grid;
            grid-template-columns: 48px 1fr 48px;
            align-items: center;
            padding: 0 8px;
            z-index: 100;
        }

        .header-left {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .hamburger-btn {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-main);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }

        .hamburger-btn:hover {
            background: var(--item-hover);
            border-color: var(--border-strong);
            color: var(--accent);
        }

        .hamburger-btn:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .active-menu-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 21px;
            font-weight: 600;
            letter-spacing: -0.3px;
            line-height: 1.2;
            color: var(--text-main);
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding: 0 8px;
        }

        /* IKON ANIMASI PENUNJUK KE HAMBURGER */
        .menu-hint-pointer {
            position: fixed;
            top: 11px;
            left: 88px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--accent);
            color: #ffffff;
            font-size: 11px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 999px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22);
            z-index: 260;
            pointer-events: none;
            opacity: 0;
            transform: translateX(0);
            transition: opacity 0.35s ease, transform 0.35s ease;
        }

        .menu-hint-pointer.show {
            opacity: 1;
            animation: pointLeftPulse 1.1s ease-in-out infinite;
        }

        .menu-hint-pointer.hide {
            opacity: 0;
            transform: translateX(8px);
            animation: none;
        }

        @keyframes pointLeftPulse {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(-7px); }
        }

        /* BACKDROP SIDEBAR */
        .sidebar-backdrop {
            position: fixed;
            inset: 0;
            background: var(--overlay-bg);
            z-index: 190;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.25s ease, visibility 0.25s ease;
        }

        body.sidebar-open .sidebar-backdrop {
            opacity: 1;
            visibility: visible;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: var(--sidebar-width);
            max-width: 85vw;
            background-color: var(--sidebar-bg);
            border-right: 1px solid var(--border);
            box-shadow: var(--sidebar-shadow);
            display: flex;
            flex-direction: column;
            z-index: 200;
            transform: translateX(-100%);
            transition: transform 0.28s cubic-bezier(0.2, 0.7, 0.2, 1);
        }

        body.sidebar-open .sidebar {
            transform: translateX(0);
        }

        .sidebar-header {
            height: var(--header-height);
            padding: 0 14px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .sidebar-brand {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 18px;
            font-weight: 600;
            letter-spacing: 0.2px;
            color: var(--text-main);
            white-space: nowrap;
        }

        .sidebar-close-btn {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--text-sub);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.18s ease, color 0.18s ease;
        }

        .sidebar-close-btn:hover {
            background: var(--item-hover);
            color: var(--text-main);
        }

        .sidebar-body {
            flex: 1;
            overflow-y: auto;
            padding: 12px;
        }

        .menu-grid {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            text-decoration: none;
            background: var(--item-bg);
            color: var(--text-main);
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 1.35;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.18s ease;
            cursor: pointer;
        }

        .menu-icon {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
            color: var(--text-sub);
            transition: color 0.18s ease;
        }

        .menu-item span {
            flex: 1;
            text-align: left;
        }

        .menu-item .arrow {
            flex-shrink: 0;
            width: 15px;
            height: 15px;
            color: var(--text-sub);
            opacity: 0.65;
            transition: transform 0.18s ease, color 0.18s ease, opacity 0.18s ease;
        }

        .menu-item:hover {
            background: var(--item-hover);
            border-color: var(--border-strong);
        }

        .menu-item:hover .menu-icon,
        .menu-item:hover .arrow {
            color: var(--accent);
            opacity: 1;
        }

        .menu-item:hover .arrow {
            transform: translateX(2px);
        }

        .menu-item.active {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
        }

        .menu-item.active .menu-icon,
        .menu-item.active .arrow {
            color: var(--accent);
            opacity: 1;
        }

        .menu-item:active {
            transform: scale(0.99);
        }

        .menu-item:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .sidebar-footer {
            flex-shrink: 0;
            text-align: center;
            font-size: 10px;
            color: var(--text-sub);
            padding: 11px 12px;
            border-top: 1px solid var(--border);
            letter-spacing: 0.5px;
            background-color: var(--sidebar-bg);
        }

        /* AREA KONTEN UTAMA */
        .main-content {
            position: fixed;
            top: var(--header-height);
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--bg-color);
            overflow: hidden;
        }

        .content-frame {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
            background-color: var(--bg-color);
        }

        .content-frame.is-hidden {
            display: none;
        }

        /* DESAIN BERANDA */
        .dashboard-view {
            width: 100%;
            height: 100%;
            overflow-y: auto;
            padding: 24px 20px;
            display: flex;
            justify-content: center;
            position: relative;
        }

        .dashboard-view.is-hidden {
            display: none;
        }

        .dashboard-container {
            width: 100%;
            max-width: 840px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            z-index: 2;
        }

        /* Animasi Latar Belakang Subtle */
        .bg-glow {
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(201, 100, 66, 0.12) 0%, rgba(0,0,0,0) 70%);
            top: -50px;
            right: -50px;
            pointer-events: none;
            animation: pulseGlow 8s ease-in-out infinite alternate;
            z-index: 1;
        }

        @keyframes pulseGlow {
            0% { transform: scale(1) translate(0, 0); opacity: 0.6; }
            100% { transform: scale(1.2) translate(-20px, 20px); opacity: 1; }
        }

        /* Grid Ucapan Selamat */
        .greeting-grid {
            display: grid;
            grid-template-columns: 1fr;
            animation: fadeInSlideUp 0.6s ease-out;
        }

        .greeting-card {
            background: linear-gradient(135deg, var(--card-bg) 0%, var(--sidebar-bg) 100%);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 20px 24px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .greeting-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--accent-soft);
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            animation: floatIcon 3s ease-in-out infinite;
        }

        @keyframes floatIcon {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }

        .greeting-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 24px;
            font-weight: 600;
            color: var(--text-main);
            line-height: 1.25;
            min-width: 0;
        }

        /* Pengumuman Card */
        .announcement-box {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px 24px;
            box-shadow: var(--shadow);
            animation: fadeInSlideUp 0.7s ease-out;
        }

        .announcement-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }

        .announcement-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .badge-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: var(--accent);
            animation: pulseDot 1.5s infinite;
        }

        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.8); }
        }

        .announcement-text-box {
            width: 100%;
            min-height: 90px;
            background: var(--bg-color);
            border: 1px solid var(--border-strong);
            border-radius: 12px;
            padding: 14px 16px;
            color: var(--text-main);
            font-family: inherit;
            font-size: 14px;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        /* Quick Shortcut Menu Cards */
        .quick-access-section {
            animation: fadeInSlideUp 0.8s ease-out;
        }

        .section-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-sub);
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .quick-access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
        }

        .quick-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 15px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-main);
            box-shadow: var(--shadow);
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
            cursor: pointer;
            min-width: 0;
        }

        .quick-card:hover {
            transform: translateY(-3px);
            border-color: var(--accent);
            box-shadow: 0 6px 16px rgba(0,0,0,0.08);
        }

        .quick-card-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--accent-soft);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .quick-card-icon svg {
            width: 19px;
            height: 19px;
        }

        .quick-card-title {
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.3;
        }

        @keyframes fadeInSlideUp {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* OVERLAY ANIMASI LOADING IFRAME */
        .iframe-loading {
            position: absolute;
            inset: 0;
            background-color: var(--bg-color);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            z-index: 20;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }

        .iframe-loading.active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .spinner {
            width: 36px;
            height: 36px;
            border: 3px solid var(--border-strong);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.75s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .loading-text {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-sub);
        }

        @media (max-width: 600px) {
            .greeting-card {
                padding: 16px 18px;
            }
            .greeting-title {
                font-size: 21px;
            }
            .quick-access-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <header>
        <div class="header-left">
            <button
                type="button"
                class="hamburger-btn"
                id="hamburgerBtn"
                aria-label="Buka atau tutup menu sidebar"
                aria-expanded="false"
                aria-controls="sidebar"
            >
                <svg width="19" height="19" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <line x1="3" y1="5.5" x2="17" y2="5.5" />
                    <line x1="3" y1="10" x2="17" y2="10" />
                    <line x1="3" y1="14.5" x2="17" y2="14.5" />
                </svg>
            </button>
        </div>
        <div class="active-menu-title" id="activeMenuTitle">Beranda</div>
        <div></div>
    </header>

    <!-- IKON ANIMASI PENUNJUK KE HAMBURGER -->
    <div class="menu-hint-pointer" id="menuHintPointer" aria-hidden="true">
        <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M15 10H5" />
            <path d="M9.5 5.5L5 10l4.5 4.5" />
        </svg>
        <span>Lihat Menu Lainnya</span>
    </div>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="sidebar" id="sidebar" aria-label="Menu Navigasi">
        <div class="sidebar-header">
            <div class="sidebar-brand">Indomaret Web App</div>
            <button
                type="button"
                class="sidebar-close-btn"
                id="sidebarCloseBtn"
                aria-label="Tutup sidebar"
            >
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <line x1="5" y1="5" x2="15" y2="15" />
                    <line x1="15" y1="5" x2="5" y2="15" />
                </svg>
            </button>
        </div>

        <div class="sidebar-body">
            <nav class="menu-grid">
                <a href="#dashboard" data-dashboard="true" class="menu-item active">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Beranda</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="cek_harga.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                    <span>Cek Harga Produk</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="scan_itt.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="10" height="10" rx="1"/></svg>
                    <span>Scan ITT PJR</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="plano.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>
                    <span>Cek Planogram</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="qr_code.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/><path d="M14 20h3v1h-3z"/></svg>
                    <span>Buat QRCode</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="stock_opname.php" target="_self" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                    <span>Stock Opname</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="sales_harian.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span>Laporan Sales Harian</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="sales_palmur.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    <span>Laporan Paling Murah</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="pos_manualan.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/><path d="M6 8h4"/><path d="M6 12h8"/></svg>
                    <span>POS Kasir Manualan</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="http://192.168.137.1:3000/index2.html" target="_self" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01"/><path d="M18 12h.01"/></svg>
                    <span>Rekap Kas Induk &amp; Anak</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="database.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                    <span>Pengaturan Database</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">~ M.H.R ~</div>
    </aside>

    <main class="main-content">
        <!-- HALAMAN UTAMA / BERANDA -->
        <section class="dashboard-view" id="dashboardView" aria-label="Beranda Pengumuman">
            <div class="bg-glow"></div>

            <div class="dashboard-container">
                <!-- Grid Ucapan Selamat -->
                <div class="greeting-grid">
                    <div class="greeting-card">
                        <div class="greeting-icon" id="greetingIcon" aria-hidden="true"></div>
                        <h1 class="greeting-title" id="greetingText">Selamat Malam</h1>
                    </div>
                </div>

                <!-- Announcement Area -->
                <div class="announcement-box">
                    <div class="announcement-header">
                        <span class="announcement-badge">
                            <span class="badge-dot"></span> Pengumuman
                        </span>
                    </div>
                    <div class="announcement-text-box" id="announcementText">Tidak ada informasi penting hari ini ...</div>
                </div>

                <!-- Akses Cepat Menu -->
                <div class="quick-access-section">
                    <div class="section-title">Akses Cepat Menu</div>
                    <div class="quick-access-grid">
                        <div class="quick-card" onclick="openMenuByUrl('cek_harga.php', 'Cek Harga Produk')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                            </div>
                            <div class="quick-card-title">Cek Harga Produk</div>
                        </div>

                        <div class="quick-card" onclick="window.location.href='stock_opname.php'">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                            </div>
                            <div class="quick-card-title">Stock Opname</div>
                        </div>

                        <div class="quick-card" onclick="openMenuByUrl('sales_harian.php', 'Laporan Sales Harian')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            </div>
                            <div class="quick-card-title">Laporan Sales Harian</div>
                        </div>

                        <div class="quick-card" onclick="openMenuByUrl('sales_palmur.php', 'Laporan Paling Murah')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                            </div>
                            <div class="quick-card-title">Laporan Paling Murah</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ANIMASI LOADING SAAT MEMUAT MENU DI IFRAME -->
        <div class="iframe-loading" id="iframeLoading" aria-live="polite">
            <div class="spinner" aria-hidden="true"></div>
            <div class="loading-text" id="loadingText">Memuat halaman...</div>
        </div>

        <iframe
            name="contentFrame"
            id="contentFrame"
            class="content-frame is-hidden"
            src="about:blank"
            title="Konten Halaman Menu"
        ></iframe>
    </main>

    <script>
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const menuHintPointer = document.getElementById('menuHintPointer');
        const activeMenuTitle = document.getElementById('activeMenuTitle');
        const dashboardView = document.getElementById('dashboardView');
        const contentFrame = document.getElementById('contentFrame');
        const iframeLoading = document.getElementById('iframeLoading');
        const loadingText = document.getElementById('loadingText');
        const menuItems = document.querySelectorAll('.menu-item');
        const greetingText = document.getElementById('greetingText');
        const greetingIcon = document.getElementById('greetingIcon');

        const directNavigateUrls = new Set([
            'stock_opname.php',
            'http://192.168.137.1:3000/index2.html'
        ]);

        let hintDismissed = false;

        const icons = {
            pagi: `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="M20 12h2"/><path d="m19.07 4.93-1.41 1.41"/><path d="M15.947 12.65a4 4 0 0 0-5.925-4.128"/><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6Z"/></svg>`,
            siang: `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>`,
            sore: `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10V2"/><path d="m4.93 10.93 1.41 1.41"/><path d="M2 18h2"/><path d="M20 18h2"/><path d="m19.07 10.93-1.41 1.41"/><path d="M22 22H2"/><path d="m16 6-4 4-4-4"/><path d="M16 18a4 4 0 0 0-8 0"/></svg>`,
            malam: `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>`
        };

        /* Update Ucapan Waktu & Ikon */
        function updateGreeting() {
            const hr = new Date().getHours();
            if (hr >= 4 && hr < 11) {
                greetingText.textContent = "Selamat Pagi";
                greetingIcon.innerHTML = icons.pagi;
            } else if (hr >= 11 && hr < 15) {
                greetingText.textContent = "Selamat Siang";
                greetingIcon.innerHTML = icons.siang;
            } else if (hr >= 15 && hr < 18) {
                greetingText.textContent = "Selamat Sore";
                greetingIcon.innerHTML = icons.sore;
            } else {
                greetingText.textContent = "Selamat Malam";
                greetingIcon.innerHTML = icons.malam;
            }
        }

        setInterval(updateGreeting, 60000);
        updateGreeting();

        function dismissMenuHint() {
            if (hintDismissed) return;
            hintDismissed = true;
            menuHintPointer.classList.remove('show');
            menuHintPointer.classList.add('hide');
        }

        function setSidebarOpen(isOpen) {
            document.body.classList.toggle('sidebar-open', isOpen);
            hamburgerBtn.setAttribute('aria-expanded', String(isOpen));
            if (isOpen) {
                dismissMenuHint();
            }
        }

        function showLoading(label) {
            loadingText.textContent = 'Memuat ' + label + '...';
            iframeLoading.classList.add('active');
        }

        function hideLoading() {
            iframeLoading.classList.remove('active');
        }

        function openMenuByUrl(url, label) {
            if (directNavigateUrls.has(url)) {
                window.location.href = url;
                return;
            }

            menuItems.forEach(function (item) {
                const itemUrl = item.getAttribute('href');
                if (itemUrl === url) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });

            activeMenuTitle.textContent = label;
            dashboardView.classList.add('is-hidden');
            contentFrame.classList.remove('is-hidden');
            showLoading(label);
            contentFrame.setAttribute('src', url);
        }

        window.addEventListener('DOMContentLoaded', function () {
            setTimeout(function () {
                if (!hintDismissed && !document.body.classList.contains('sidebar-open')) {
                    menuHintPointer.classList.add('show');
                }
            }, 350);

            setTimeout(dismissMenuHint, 6500);
        });

        hamburgerBtn.addEventListener('click', function () {
            const isOpen = document.body.classList.contains('sidebar-open');
            setSidebarOpen(!isOpen);
        });

        sidebarCloseBtn.addEventListener('click', function () {
            setSidebarOpen(false);
        });

        sidebarBackdrop.addEventListener('click', function () {
            setSidebarOpen(false);
        });

        contentFrame.addEventListener('load', function () {
            const currentSrc = contentFrame.getAttribute('src') || '';
            if (currentSrc && currentSrc !== 'about:blank') {
                hideLoading();
            }
        });

        menuItems.forEach(function (link) {
            link.addEventListener('click', function (e) {
                const url = this.getAttribute('href');
                const isDashboard = this.dataset.dashboard === 'true';

                if (!isDashboard && directNavigateUrls.has(url)) {
                    dismissMenuHint();
                    setSidebarOpen(false);
                    return;
                }

                e.preventDefault();
                dismissMenuHint();

                const label = this.querySelector('span').textContent.trim();

                menuItems.forEach(function (item) {
                    item.classList.remove('active');
                });
                this.classList.add('active');
                activeMenuTitle.textContent = label;
                setSidebarOpen(false);

                if (isDashboard) {
                    hideLoading();
                    contentFrame.classList.add('is-hidden');
                    contentFrame.setAttribute('src', 'about:blank');
                    dashboardView.classList.remove('is-hidden');
                } else {
                    dashboardView.classList.add('is-hidden');
                    contentFrame.classList.remove('is-hidden');
                    showLoading(label);
                    contentFrame.setAttribute('src', url);
                }
            });
        });
    </script>

</body>
</html>
