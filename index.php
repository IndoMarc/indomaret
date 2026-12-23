<?php
require_once __DIR__ . '/auth_toko.php';
requireStoreLogin('Beranda');

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();

    header('Location: index.php');
    exit;
}

$kode_toko = $_SESSION['kode_toko'] ?? '';
$nama_toko = $_SESSION['nama_toko'] ?? '';
$toko_label = trim($kode_toko . ($nama_toko !== '' ? ' - ' . $nama_toko : ''));
$kode_tampil = $kode_toko !== '' ? $kode_toko : '-';
$nama_tampil = $nama_toko !== '' ? $nama_toko : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>INDOMARET<?= $kode_toko !== '' ? ' - ' . htmlspecialchars($kode_toko) : '' ?></title>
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
            --danger: #d9534f;
            --danger-soft: rgba(217, 83, 79, 0.12);
            --item-bg: #ffffff;
            --item-hover: #f5f4ee;
            --overlay-bg: rgba(41, 38, 27, 0.42);
            --shadow: 0 2px 8px rgba(41, 38, 27, 0.05), 0 8px 24px rgba(41, 38, 27, 0.04);
            --popover-shadow: 0 10px 30px rgba(41, 38, 27, 0.16), 0 2px 8px rgba(41, 38, 27, 0.08);
            --sidebar-shadow: 4px 0 24px rgba(41, 38, 27, 0.14);
            --sidebar-width: 300px;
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
                --danger: #e57373;
                --danger-soft: rgba(229, 115, 115, 0.16);
                --item-bg: #2a2a28;
                --item-hover: #353532;
                --overlay-bg: rgba(0, 0, 0, 0.62);
                --shadow: 0 2px 8px rgba(0, 0, 0, 0.2), 0 8px 24px rgba(0, 0, 0, 0.2);
                --popover-shadow: 0 12px 32px rgba(0, 0, 0, 0.45), 0 2px 8px rgba(0, 0, 0, 0.3);
                --sidebar-shadow: 4px 0 24px rgba(0, 0, 0, 0.45);
            }
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            width: 100%;
            max-width: 100vw;
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            overflow-x: clip;
            overscroll-behavior-x: none;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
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
            grid-template-columns: 48px minmax(0, 1fr) 48px;
            align-items: center;
            padding: 0 8px;
            gap: 6px;
            z-index: 100;
            overflow: hidden;
        }

        .header-left,
        .header-right {
            position: relative;
            display: flex;
            align-items: center;
            min-width: 0;
        }

        .header-left {
            justify-content: flex-start;
        }

        .header-right {
            justify-content: flex-end;
        }

        .hamburger-btn,
        .account-btn {
            width: 36px;
            height: 36px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-main);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.15s ease;
        }

        .hamburger-btn {
            border-radius: 9px;
        }

        .hamburger-btn:hover,
        .account-btn:hover,
        .account-btn[aria-expanded="true"] {
            background: var(--item-hover);
            border-color: var(--border-strong);
            color: var(--accent);
        }

        .account-btn[aria-expanded="true"] {
            background: var(--accent-soft);
            border-color: var(--accent);
        }

        .hamburger-btn:focus-visible,
        .account-btn:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .active-menu-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 19px;
            font-weight: 600;
            line-height: 1.2;
            color: var(--text-main);
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            padding: 0 4px;
            min-width: 0;
        }

        /* POPUP AKUN ALA GMAIL */
        .account-popover {
            position: fixed;
            top: calc(var(--header-height) + 8px);
            right: 12px;
            width: 296px;
            max-width: calc(100vw - 24px);
            background: var(--card-bg);
            border: 1px solid var(--border-strong);
            border-radius: 18px;
            box-shadow: var(--popover-shadow);
            padding: 16px;
            z-index: 300;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-6px) scale(0.98);
            transform-origin: top right;
            transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
        }

        .account-popover.is-open {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .popover-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            background: var(--bg-color);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 3px;
            margin-bottom: 12px;
        }

        .popover-tab-btn {
            border: none;
            background: transparent;
            color: var(--text-sub);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            padding: 7px 8px;
            border-radius: 7px;
            cursor: pointer;
            transition: background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
            white-space: nowrap;
        }

        .popover-tab-btn:hover {
            color: var(--text-main);
        }

        .popover-tab-btn.is-active {
            background: var(--card-bg);
            color: var(--accent);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .popover-tab-btn:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 1px;
        }

        .popover-tab-panel {
            display: none;
        }

        .popover-tab-panel.is-active {
            display: block;
        }

        .account-popover-top {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }

        .account-avatar-lg {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: var(--accent-soft);
            color: var(--accent);
            border: 1px solid var(--border-strong);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
        }

        .account-popover-caption {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-sub);
            letter-spacing: 0.3px;
        }

        .account-info-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 12px 0;
        }

        .account-info-item {
            background: var(--bg-color);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 9px 12px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .account-info-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: var(--text-sub);
            text-align: center;
        }

        .account-info-value {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
            word-break: break-word;
            text-align: center;
        }

        .wa-contact-card {
            background: var(--bg-color);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 12px;
            text-align: center;
            margin: 12px 0;
        }

        .wa-contact-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 4px;
        }

        .wa-contact-desc {
            font-size: 12px;
            color: var(--text-sub);
            line-height: 1.45;
            margin-bottom: 10px;
        }

        .wa-contact-number {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: 0.3px;
        }

        .popover-wa-btn {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #16a34a;
            background-color: #16a34a;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.15s ease;
        }

        .popover-wa-btn:hover {
            background-color: #15803d;
            border-color: #15803d;
        }

        .popover-wa-btn:focus-visible {
            outline: 2px solid #16a34a;
            outline-offset: 2px;
        }

        .popover-logout-btn {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid rgba(217, 83, 79, 0.35);
            background-color: rgba(217, 83, 79, 0.1);
            color: #d9534f;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
        }

        .popover-logout-btn:hover {
            background-color: #d9534f;
            border-color: #d9534f;
            color: #ffffff;
        }

        .popover-logout-btn:focus-visible {
            outline: 2px solid #d9534f;
            outline-offset: 2px;
        }

        /* IKON ANIMASI PENUNJUK KE HAMBURGER */
        .menu-hint-pointer {
            position: fixed;
            top: 11px;
            left: 88px;
            max-width: calc(100vw - 104px);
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
            white-space: nowrap;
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

        /* SIDEBAR STRUCTURE */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: var(--sidebar-width);
            max-width: 88vw;
            background-color: var(--sidebar-bg);
            border-right: 1px solid var(--border);
            box-shadow: var(--sidebar-shadow);
            display: flex;
            flex-direction: column;
            z-index: 200;
            transform: translateX(-100%);
            transition: transform 0.28s cubic-bezier(0.2, 0.7, 0.2, 1);
            overflow: hidden;
        }

        body.sidebar-open .sidebar {
            transform: translateX(0);
        }

        .sidebar-header {
            height: var(--header-height);
            padding: 0 16px;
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
            color: var(--text-main);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
            flex-shrink: 0;
            transition: background 0.18s ease, color 0.18s ease;
        }

        .sidebar-close-btn:hover {
            background: var(--item-hover);
            color: var(--text-main);
        }

        .sidebar-body {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior-x: none;
            padding: 12px 12px 16px 12px;
        }

        /* MENU LIST STYLING */
        .menu-grid {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .menu-group-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 700;
            color: var(--text-sub);
            letter-spacing: 0.4px;
            padding: 9px 4px 2px 4px;
            user-select: none;
        }

        .menu-group-label:first-child {
            padding-top: 2px;
        }

        .menu-group-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background-color: var(--border-strong);
            opacity: 0.75;
        }

        .menu-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            text-decoration: none;
            background: var(--item-bg);
            color: var(--text-main);
            padding: 10.5px 12px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 1.35;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease;
            position: relative;
            cursor: pointer;
            min-width: 0;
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
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .menu-lock-icon {
            flex-shrink: 0;
            width: 14px;
            height: 14px;
            color: var(--accent);
            opacity: 0.9;
        }

        .menu-item .arrow {
            flex-shrink: 0;
            width: 14px;
            height: 14px;
            color: var(--text-sub);
            opacity: 0.5;
            transition: color 0.18s ease, opacity 0.18s ease;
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

        .menu-item.active {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
            font-weight: 600;
        }

        .menu-item.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 20%;
            bottom: 20%;
            width: 3px;
            background-color: var(--accent);
            border-radius: 0 3px 3px 0;
        }

        .menu-item.active .menu-icon,
        .menu-item.active .arrow {
            color: var(--accent);
            opacity: 1;
        }

        .menu-item:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .sidebar-footer {
            flex-shrink: 0;
            text-align: center;
            font-size: 10.5px;
            color: var(--text-sub);
            padding: 10px 12px;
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
            width: 100%;
            background-color: var(--bg-color);
            overflow: hidden;
            overscroll-behavior-x: none;
        }

        .content-frame {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
            background-color: var(--bg-color);
        }

        .content-frame.is-hidden,
        .dashboard-view.is-hidden {
            display: none;
        }

        /* DESAIN BERANDA (RAPI, RINGKAS, TANPA GESER SAMPING) */
        .dashboard-view {
            width: 100%;
            max-width: 100%;
            height: 100%;
            overflow-y: auto;
            overflow-x: clip;
            overscroll-behavior-x: none;
            touch-action: pan-y;
            padding: 14px 16px 22px;
            display: flex;
            justify-content: center;
            position: relative;
        }

        .dashboard-container {
            width: 100%;
            max-width: 840px;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 14px;
            z-index: 2;
        }

        .bg-glow {
            position: absolute;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(201, 100, 66, 0.12) 0%, rgba(0, 0, 0, 0) 70%);
            top: -80px;
            right: -80px;
            pointer-events: none;
            animation: pulseGlow 8s ease-in-out infinite alternate;
            z-index: 1;
        }

        @keyframes pulseGlow {
            0% { transform: scale(1) translate(0, 0); opacity: 0.6; }
            100% { transform: scale(1.12) translate(-12px, 12px); opacity: 0.95; }
        }

        .announcement-box {
            width: 100%;
            min-width: 0;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: var(--shadow);
            animation: fadeInSlideUp 0.55s ease-out;
        }

        .announcement-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 11px;
            padding-bottom: 9px;
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
        }

        .announcement-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .announcement-store {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--text-sub);
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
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

        .info-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 0;
        }

        .info-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: var(--bg-color);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 12.2px;
            line-height: 1.48;
            color: var(--text-main);
            min-width: 0;
            transition: border-color 0.18s ease;
        }

        .info-row:hover {
            border-color: var(--border-strong);
        }

        .info-row-bullet {
            flex-shrink: 0;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
            margin-top: 6px;
        }

        .info-row-text {
            flex: 1;
            min-width: 0;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .info-row-text strong {
            color: var(--text-main);
            font-weight: 600;
        }

        .quick-access-section {
            width: 100%;
            min-width: 0;
            animation: fadeInSlideUp 0.7s ease-out;
        }

        .section-title {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-sub);
            text-transform: uppercase;
            margin-bottom: 9px;
            letter-spacing: 0.6px;
            text-align: center;
        }

        /* GRID 2 KOLOM PER BARIS */
        .quick-access-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            width: 100%;
        }

        .quick-card {
            width: 100%;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 13px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
            color: var(--text-main);
            box-shadow: var(--shadow);
            transition: border-color 0.2s ease, background 0.2s ease, transform 0.18s ease;
            cursor: pointer;
            min-width: 0;
            overflow: hidden;
            font-family: inherit;
        }

        .quick-card:hover {
            transform: translateY(-1px);
            border-color: var(--accent);
            background: var(--item-hover);
        }

        .quick-card:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .quick-card-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: var(--accent-soft);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .quick-card-title {
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.3;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        @keyframes fadeInSlideUp {
            from {
                opacity: 0;
                transform: translateY(12px);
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
            width: 32px;
            height: 32px;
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

        /* MODAL KODE AKSES MENU TERKUNCI */
        .access-modal-backdrop {
            position: fixed;
            inset: 0;
            background: var(--overlay-bg);
            backdrop-filter: blur(2px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 500;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }

        .access-modal-backdrop.is-open {
            opacity: 1;
            visibility: visible;
        }

        .access-modal {
            width: 100%;
            max-width: 410px;
            background: var(--card-bg);
            border: 1px solid var(--border-strong);
            border-radius: 16px;
            box-shadow: var(--popover-shadow);
            padding: 20px;
            transform: translateY(10px) scale(0.98);
            transition: transform 0.2s ease;
        }

        .access-modal-backdrop.is-open .access-modal {
            transform: translateY(0) scale(1);
        }

        .access-modal-header {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 10px;
        }

        .access-modal-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--accent-soft);
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .access-modal-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 18px;
            font-weight: 600;
            color: var(--text-main);
        }

        .access-modal-subtitle {
            font-size: 12px;
            color: var(--text-sub);
        }

        .access-modal-warning {
            background: var(--danger-soft);
            border: 1px solid rgba(217, 83, 79, 0.35);
            color: var(--text-main);
            border-radius: 10px;
            padding: 11px 12px;
            font-size: 12.5px;
            line-height: 1.5;
            margin-bottom: 14px;
        }

        .access-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .access-input {
            width: 100%;
            height: 42px;
            padding: 0 42px 0 12px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--bg-color);
            color: var(--text-main);
            font-size: 13.5px;
            font-family: inherit;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .access-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .access-toggle-btn {
            position: absolute;
            right: 6px;
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            color: var(--text-sub);
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .access-toggle-btn:hover {
            background: var(--item-hover);
            color: var(--text-main);
        }

        .access-error {
            min-height: 18px;
            margin-top: 7px;
            font-size: 12px;
            font-weight: 500;
            color: var(--danger);
        }

        .access-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 14px;
        }

        .btn-cancel,
        .btn-submit {
            height: 38px;
            padding: 0 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease;
        }

        .btn-cancel {
            border: 1px solid var(--border-strong);
            background: var(--bg-color);
            color: var(--text-main);
        }

        .btn-cancel:hover {
            background: var(--item-hover);
        }

        .btn-submit {
            border: 1px solid var(--accent);
            background: var(--accent);
            color: #ffffff;
        }

        .btn-submit:hover {
            background: var(--accent-hover);
            border-color: var(--accent-hover);
        }

        @media (max-width: 600px) {
            .dashboard-view {
                padding: 10px 12px 18px;
            }

            .dashboard-container {
                gap: 12px;
            }

            .announcement-box {
                padding: 12px;
                border-radius: 12px;
            }

            .info-list {
                gap: 6px;
            }

            .info-row {
                padding: 8px 10px;
                font-size: 12px;
                line-height: 1.42;
            }

            .quick-access-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .quick-card {
                padding: 13px;
                gap: 10px;
                border-radius: 10px;
            }

            .quick-card-icon {
                width: 30px;
                height: 30px;
            }

            .quick-card-title {
                font-size: 12px;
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
        <div class="header-right">
            <button
                type="button"
                class="account-btn"
                id="accountBtn"
                aria-label="Informasi akun toko"
                aria-expanded="false"
                aria-controls="accountPopover"
                title="<?= htmlspecialchars($toko_label !== '' ? $toko_label : 'Informasi Toko') ?>"
            >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21a8 8 0 0 0-16 0" />
                    <circle cx="12" cy="8" r="4" />
                </svg>
            </button>
        </div>
    </header>

    <!-- POPUP AKUN ALA GMAIL DENGAN 2 TAB -->
    <div
        class="account-popover"
        id="accountPopover"
        role="dialog"
        aria-label="Detail Toko dan Kontak Admin"
    >
        <div class="popover-tabs" role="tablist" aria-label="Tab Akun">
            <button
                type="button"
                class="popover-tab-btn is-active"
                id="tabBtnAkun"
                role="tab"
                aria-selected="true"
                aria-controls="tabPanelAkun"
                data-tab="akun"
            >
                Informasi Akun
            </button>
            <button
                type="button"
                class="popover-tab-btn"
                id="tabBtnAdmin"
                role="tab"
                aria-selected="false"
                aria-controls="tabPanelAdmin"
                data-tab="admin"
            >
                Kontak Admin
            </button>
        </div>

        <!-- TAB 1: INFORMASI AKUN -->
        <div
            class="popover-tab-panel is-active"
            id="tabPanelAkun"
            role="tabpanel"
            aria-labelledby="tabBtnAkun"
        >
            <div class="account-popover-top">
                
            </div>

            <div class="account-info-list">
                <div class="account-info-item">
                    <span class="account-info-label">Kode Toko</span>
                    <span class="account-info-value"><?= htmlspecialchars($kode_tampil) ?></span>
                </div>
                <div class="account-info-item">
                    <span class="account-info-label">Nama Toko</span>
                    <span class="account-info-value"><?= htmlspecialchars($nama_tampil) ?></span>
                </div>
            </div>

            <a href="?action=logout" class="popover-logout-btn" id="logoutBtn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                    <polyline points="16 17 21 12 16 7" />
                    <line x1="21" y1="12" x2="9" y2="12" />
                </svg>
                <span>Logout</span>
            </a>
        </div>

        <!-- TAB 2: KONTAK ADMIN -->
        <div
            class="popover-tab-panel"
            id="tabPanelAdmin"
            role="tabpanel"
            aria-labelledby="tabBtnAdmin"
        >
            <div class="account-popover-top">
            
			</div>

            <div class="wa-contact-card">
                <div class="wa-contact-title"></div>
                <div class="wa-contact-desc">Butuh bantuan atau kode akses ?</div>
                <div class="wa-contact-number"></div>
            </div>

            <a
                href="https://wa.me/6285692903090"
                target="_blank"
                rel="noopener noreferrer"
                class="popover-wa-btn"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                </svg>
                <span>Chat WhatsApp</span>
            </a>
        </div>
    </div>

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
            <div class="sidebar-brand">Indomaret Web Apps</div>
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
                <div class="menu-group-label">Home</div>

                <a href="#dashboard" data-dashboard="true" class="menu-item active">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Beranda</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>

                <div class="menu-group-label">Menu Bebas Akses</div>

                <a href="cek_harga.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                    <span>Cek Harga Produk</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="cek_barcode.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 5v14"/><path d="M8 5v14"/><path d="M12 5v14"/><path d="M17 5v14"/><path d="M21 5v14"/></svg>
                    <span>Cek Barcode PLU</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="scan_itt.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="8" y1="8" x2="8" y2="9"/><line x1="12" y1="8" x2="12" y2="9"/><line x1="16" y1="8" x2="16" y2="9"/><line x1="8" y1="15" x2="8" y2="16"/><line x1="12" y1="15" x2="12" y2="16"/><line x1="16" y1="15" x2="16" y2="16"/></svg>
                    <span>Scan ITT PJR</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="qr_code.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/><path d="M14 20h3"/></svg>
                    <span>Buat QR Code</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="pos_manualan.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/></svg>
                    <span>POS Kasir Manualan</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="sales_harian.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/><line x1="3" y1="20" x2="21" y2="20"/></svg>
                    <span>Laporan Sales Harian</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="sales_palmur.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="9" y1="15" x2="15" y2="9"/><circle cx="9.5" cy="9.5" r="1"/><circle cx="14.5" cy="14.5" r="1"/></svg>
                    <span>Laporan Paling Murah</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>

                <div class="menu-group-label">Menu Akses Terbatas</div>

                <a href="stock_opname_v1.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 3h6v3H9z"/><polyline points="9 12 11 14 15 10"/><line x1="9" y1="17" x2="15" y2="17"/></svg>
                    <span>Stock Opname V1</span>
                    <svg class="menu-lock-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Terkunci"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="stock_opname_v2.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 3h6v3H9z"/><polyline points="9 12 11 14 15 10"/><line x1="9" y1="17" x2="15" y2="17"/></svg>
                    <span>Stock Opname V2</span>
                    <svg class="menu-lock-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Terkunci"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
                <a href="rekap_kas.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                    <span>Rekap Kas POS.Net</span>
                    <svg class="menu-lock-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="Terkunci"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>

                <div style="display: none;" class="menu-group-label">Lainnya</div>

                <a style="display: none;" href="tutorial.php" target="contentFrame" class="menu-item">
                    <svg class="menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                    <span>Video Tutorial</span>
                    <svg class="arrow" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3l5 5-5 5"/></svg>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">~ &copy; M.H.R ~</div>
    </aside>

    <main class="main-content">
        <!-- HALAMAN UTAMA / BERANDA -->
        <section class="dashboard-view" id="dashboardView" aria-label="Beranda Pengumuman">
            <div class="bg-glow"></div>

            <div class="dashboard-container">
                <div class="announcement-box">
                    <div class="announcement-header">
                        <span class="announcement-badge">
                            <span class="badge-dot"></span> Informasi Apps
                        </span>
                        <?php if ($toko_label !== ''): ?>
                            <span class="announcement-store"><?= htmlspecialchars($toko_label) ?></span>
                        <?php endif; ?>
                    </div>

                    <ul class="info-list" id="announcementText">
                        <li class="info-row">
                            <span class="info-row-bullet" aria-hidden="true"></span>
                            <div class="info-row-text">
                                Menu <strong>Cek Harga Produk</strong>, <strong>Scan ITT PJR</strong>, dan <strong>POS Kasir Manualan</strong> menggunakan <strong>Data Produk</strong> dari toko <strong>SDS</strong>, dan menu <strong>Cek Barcode PLU</strong> dari toko <strong>SDN</strong>.
                            </div>
                        </li>                   

                        <li class="info-row">
                            <span class="info-row-bullet" aria-hidden="true"></span>
                            <div class="info-row-text">
                                Gunakan <strong>EMAIL TOKO</strong> untuk mengirim <strong>Data Kas</strong> untuk di unggah ke menu <strong>Rekap Kas POS.Net</strong> dan <strong>Data Stok</strong> untuk di unggah ke menu <strong>Stock Opname</strong>.
                            </div>
                        </li>

                        <li class="info-row">
                            <span class="info-row-bullet" aria-hidden="true"></span>
                            <div class="info-row-text">
                                Menu <strong>Laporan Sales Harian</strong> agar growth-nya terisi pastikan <strong>bulan lalu</strong> diisi terlebih dahulu.
                            </div>
                        </li>

                        <li class="info-row">
                            <span class="info-row-bullet" aria-hidden="true"></span>
                            <div class="info-row-text">
                                Menu <strong>Laporan Sales Paling Murah</strong> setiap <strong>hari Kamis</strong> hapus data terlebih dahulu untuk input item promo yang terbaru.
                            </div>
                        </li>
						
						<li class="info-row">
                            <span class="info-row-bullet" aria-hidden="true"></span>
                            <div class="info-row-text">
                                Semua <strong>Menu Akses Terbatas</strong> (<strong>Stock Opname V1</strong>, <strong>Stock Opname V2</strong>, dan <strong>Rekap Kas POS.Net</strong>) dikunci dan memerlukan kode akses untuk menggunakannya.
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="quick-access-section">
                    <div class="section-title">- Shortcut Menu -</div>
                    <div class="quick-access-grid">
                        <button type="button" class="quick-card" onclick="openMenuByUrl('cek_harga.php', 'Cek Harga Produk')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                            </div>
                            <div class="quick-card-title">Cek Harga Produk</div>
                        </button>

                        <button type="button" class="quick-card" onclick="openMenuByUrl('qr_code.php', 'Buat QR Code')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/><path d="M14 20h3"/></svg>
                            </div>
                            <div class="quick-card-title">Buat QR Code</div>
                        </button>

                        <button type="button" class="quick-card" onclick="openMenuByUrl('sales_harian.php', 'Laporan Sales Harian')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/><line x1="3" y1="20" x2="21" y2="20"/></svg>
                            </div>
                            <div class="quick-card-title">Laporan Sales Harian</div>
                        </button>

                        <button type="button" class="quick-card" onclick="openMenuByUrl('sales_palmur.php', 'Laporan Paling Murah')">
                            <div class="quick-card-icon">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="9" y1="15" x2="15" y2="9"/><circle cx="9.5" cy="9.5" r="1"/><circle cx="14.5" cy="14.5" r="1"/></svg>
                            </div>
                            <div class="quick-card-title">Laporan Paling Murah</div>
                        </button>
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

    <!-- MODAL INPUT KODE AKSES MENU TERKUNCI -->
    <div
        class="access-modal-backdrop"
        id="accessModalBackdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="accessModalTitle"
        aria-describedby="accessModalWarning"
    >
        <div class="access-modal" id="accessModal">
            <div class="access-modal-header">
                <div class="access-modal-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </div>
                <div>
                    <div class="access-modal-title" id="accessModalTitle">Kode Akses Diperlukan</div>
                    <div class="access-modal-subtitle" id="accessModalSubtitle">Menu Premium</div>
                </div>
            </div>

            <div class="access-modal-warning" id="accessModalWarning">
                Harap input kode akses untuk menggunakan menu ini !
            </div>

            <form id="accessModalForm" novalidate>
                <div class="access-input-group">
                    <input
                        type="password"
                        id="accessCodeInput"
                        class="access-input"
                        placeholder="Masukkan kode akses"
                        autocomplete="off"
                        required
                    />
                    <button
                        type="button"
                        class="access-toggle-btn"
                        id="toggleAccessCodeBtn"
                        aria-label="Tampilkan atau sembunyikan kode akses"
                    >
                        <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                    </button>
                </div>
                <div class="access-error" id="accessErrorMsg" role="alert"></div>

                <div class="access-modal-actions">
                    <button type="button" class="btn-cancel" id="cancelAccessBtn">Batal</button>
                    <button type="submit" class="btn-submit">Lanjutkan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ACTIVE_STORE_CODE = <?= json_encode($kode_toko) ?>;
        const PROTECTED_MENUS = {
            'stock_opname_v1.php': {
                label: 'Stock Opname V1',
                code: '@IndomaretApps'
            },
            'stock_opname_v2.php': {
                label: 'Stock Opname V2',
                code: '@IndomaretApps'
            },
            'rekap_kas.php': {
                label: 'Rekap Kas POS.Net',
                code: '@IndomaretApps'
            }
        };

        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const accountBtn = document.getElementById('accountBtn');
        const accountPopover = document.getElementById('accountPopover');
        const popoverTabBtns = document.querySelectorAll('.popover-tab-btn');
        const popoverTabPanels = {
            akun: document.getElementById('tabPanelAkun'),
            admin: document.getElementById('tabPanelAdmin')
        };
        const menuHintPointer = document.getElementById('menuHintPointer');
        const activeMenuTitle = document.getElementById('activeMenuTitle');
        const dashboardView = document.getElementById('dashboardView');
        const contentFrame = document.getElementById('contentFrame');
        const iframeLoading = document.getElementById('iframeLoading');
        const loadingText = document.getElementById('loadingText');
        const menuItems = document.querySelectorAll('.menu-item');
        const logoutBtn = document.getElementById('logoutBtn');

        const accessModalBackdrop = document.getElementById('accessModalBackdrop');
        const accessModalSubtitle = document.getElementById('accessModalSubtitle');
        const accessModalForm = document.getElementById('accessModalForm');
        const accessCodeInput = document.getElementById('accessCodeInput');
        const toggleAccessCodeBtn = document.getElementById('toggleAccessCodeBtn');
        const cancelAccessBtn = document.getElementById('cancelAccessBtn');
        const accessErrorMsg = document.getElementById('accessErrorMsg');

        const LAST_MENU_STORAGE_KEY = `indomaret_last_opened_menu_${ACTIVE_STORE_CODE || 'default'}_v1`;
        const UNLOCK_STORAGE_KEY = `indomaret_premium_unlocked_${ACTIVE_STORE_CODE || 'default'}_v1`;

        let hintDismissed = false;
        let pendingProtectedMenu = null;
        let isPremiumUnlocked = loadPremiumUnlocked();

        function loadPremiumUnlocked() {
            try {
                return sessionStorage.getItem(UNLOCK_STORAGE_KEY) === 'true';
            } catch (err) {
                return false;
            }
        }

        function markPremiumUnlocked() {
            isPremiumUnlocked = true;
            try {
                sessionStorage.setItem(UNLOCK_STORAGE_KEY, 'true');
            } catch (err) {
                // Abaikan jika storage penuh atau diblokir browser
            }
        }

        function saveLastMenu(state) {
            try {
                localStorage.setItem(LAST_MENU_STORAGE_KEY, JSON.stringify(state));
            } catch (err) {
                // Abaikan jika storage penuh atau diblokir browser
            }
        }

        function getLastMenu() {
            try {
                const raw = localStorage.getItem(LAST_MENU_STORAGE_KEY);
                return raw ? JSON.parse(raw) : null;
            } catch (err) {
                return null;
            }
        }

        function dismissMenuHint() {
            if (hintDismissed) return;
            hintDismissed = true;
            menuHintPointer.classList.remove('show');
            menuHintPointer.classList.add('hide');
        }

        function setAccountPopoverOpen(isOpen) {
            accountPopover.classList.toggle('is-open', isOpen);
            accountBtn.setAttribute('aria-expanded', String(isOpen));
        }

        function setSidebarOpen(isOpen) {
            document.body.classList.toggle('sidebar-open', isOpen);
            hamburgerBtn.setAttribute('aria-expanded', String(isOpen));
            if (isOpen) {
                setAccountPopoverOpen(false);
                dismissMenuHint();
            }
        }

        function openAccessModal(url, label, shouldSave, fallbackToDashboard = false) {
            pendingProtectedMenu = { url, label, shouldSave, fallbackToDashboard };
            accessModalSubtitle.textContent = label;
            accessCodeInput.value = '';
            accessCodeInput.type = 'password';
            accessErrorMsg.textContent = '';
            setAccountPopoverOpen(false);
            accessModalBackdrop.classList.add('is-open');
            setTimeout(function () {
                accessCodeInput.focus();
            }, 60);
        }

        function closeAccessModal(runFallback = true) {
            const shouldFallback = runFallback && pendingProtectedMenu && pendingProtectedMenu.fallbackToDashboard;
            pendingProtectedMenu = null;
            accessCodeInput.value = '';
            accessErrorMsg.textContent = '';
            accessModalBackdrop.classList.remove('is-open');
            if (shouldFallback) {
                openDashboard(false);
            }
        }

        function showLoading(label) {
            loadingText.textContent = 'Memuat ' + label + '...';
            iframeLoading.classList.add('active');
        }

        function hideLoading() {
            iframeLoading.classList.remove('active');
        }

        function setActiveMenuItem(matcherFn) {
            menuItems.forEach(function (item) {
                if (matcherFn(item)) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });
        }

        function openDashboard(shouldSave = true) {
            setActiveMenuItem(function (item) {
                return item.dataset.dashboard === 'true';
            });
            activeMenuTitle.textContent = 'Beranda';
            hideLoading();
            contentFrame.classList.add('is-hidden');
            contentFrame.setAttribute('src', 'about:blank');
            dashboardView.classList.remove('is-hidden');

            if (shouldSave) {
                saveLastMenu({
                    isDashboard: true,
                    url: '#dashboard',
                    label: 'Beranda'
                });
            }
        }

        function openMenuByUrl(url, label, shouldSave = true, options = {}) {
            const protectedCfg = PROTECTED_MENUS[url];
            if (protectedCfg && !isPremiumUnlocked) {
                openAccessModal(
                    url,
                    protectedCfg.label || label,
                    shouldSave,
                    Boolean(options.fallbackToDashboard)
                );
                return;
            }

            setActiveMenuItem(function (item) {
                return item.getAttribute('href') === url;
            });

            activeMenuTitle.textContent = label;
            dashboardView.classList.add('is-hidden');
            contentFrame.classList.remove('is-hidden');
            showLoading(label);
            contentFrame.setAttribute('src', url);

            if (shouldSave) {
                saveLastMenu({
                    isDashboard: false,
                    url: url,
                    label: label
                });
            }
        }

        function restoreLastMenu() {
            const saved = getLastMenu();
            if (!saved || saved.isDashboard) {
                openDashboard(false);
                return;
            }

            const matchedItem = Array.from(menuItems).find(function (item) {
                return item.getAttribute('href') === saved.url && item.dataset.dashboard !== 'true';
            });

            if (matchedItem && !matchedItem.classList.contains('external-link')) {
                const label = saved.label || matchedItem.querySelector('span').textContent.trim();
                openMenuByUrl(saved.url, label, false, { fallbackToDashboard: true });
            } else {
                openDashboard(false);
            }
        }

        popoverTabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetTab = this.dataset.tab;

                popoverTabBtns.forEach(function (b) {
                    const isActive = b === btn;
                    b.classList.toggle('is-active', isActive);
                    b.setAttribute('aria-selected', String(isActive));
                });

                Object.keys(popoverTabPanels).forEach(function (key) {
                    popoverTabPanels[key].classList.toggle('is-active', key === targetTab);
                });
            });
        });

        toggleAccessCodeBtn.addEventListener('click', function () {
            const isPassword = accessCodeInput.type === 'password';
            accessCodeInput.type = isPassword ? 'text' : 'password';
            accessCodeInput.focus();
        });

        cancelAccessBtn.addEventListener('click', function () {
            closeAccessModal(true);
        });

        accessModalBackdrop.addEventListener('click', function (e) {
            if (e.target === accessModalBackdrop) {
                closeAccessModal(true);
            }
        });

        accessModalForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const enteredCode = accessCodeInput.value.trim();

            if (!enteredCode) {
                accessErrorMsg.textContent = 'Kode akses tidak boleh kosong.';
                accessCodeInput.focus();
                return;
            }

            const target = pendingProtectedMenu;
            const expectedCode = target && PROTECTED_MENUS[target.url]
                ? PROTECTED_MENUS[target.url].code
                : '@IndomaretApps';

            if (enteredCode !== expectedCode) {
                accessErrorMsg.textContent = 'Kode akses salah. Silakan periksa kembali.';
                accessCodeInput.select();
                return;
            }

            markPremiumUnlocked();
            closeAccessModal(false);

            if (target) {
                openMenuByUrl(target.url, target.label, target.shouldSave);
            }
        });

        window.addEventListener('DOMContentLoaded', function () {
            restoreLastMenu();

            setTimeout(function () {
                if (!hintDismissed && !document.body.classList.contains('sidebar-open')) {
                    menuHintPointer.classList.add('show');
                }
            }, 350);

            setTimeout(dismissMenuHint, 6500);
        });

        accountBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = accountPopover.classList.contains('is-open');
            setAccountPopoverOpen(!isOpen);
        });

        document.addEventListener('click', function (e) {
            if (
                accountPopover.classList.contains('is-open') &&
                !accountPopover.contains(e.target) &&
                !accountBtn.contains(e.target)
            ) {
                setAccountPopoverOpen(false);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (accessModalBackdrop.classList.contains('is-open')) {
                    closeAccessModal(true);
                    return;
                }
                setAccountPopoverOpen(false);
                setSidebarOpen(false);
            }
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

        if (logoutBtn) {
            logoutBtn.addEventListener('click', function (e) {
                if (!confirm(`Yakin ingin logout dari toko ${ACTIVE_STORE_CODE || 'ini'}?`)) {
                    e.preventDefault();
                }
            });
        }

        contentFrame.addEventListener('load', function () {
            const currentSrc = contentFrame.getAttribute('src') || '';
            if (currentSrc && currentSrc !== 'about:blank') {
                hideLoading();
            }
        });

        menuItems.forEach(function (link) {
            link.addEventListener('click', function (e) {
                dismissMenuHint();
                setAccountPopoverOpen(false);

                if (this.getAttribute('target') === '_blank') {
                    setSidebarOpen(false);
                    return;
                }

                e.preventDefault();

                const url = this.getAttribute('href');
                const isDashboard = this.dataset.dashboard === 'true';
                const label = this.querySelector('span').textContent.trim();
                setSidebarOpen(false);

                if (isDashboard) {
                    openDashboard(true);
                } else {
                    openMenuByUrl(url, label, true);
                }
            });
        });
    </script>
</body>
</html>
