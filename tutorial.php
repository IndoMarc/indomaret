<?php
require_once __DIR__ . '/auth_toko.php';
requireStoreLogin('Video Tutorial');

$videos = [
    [
        'title' => 'Stock Opname',
        'url'   => 'https://www.dropbox.com/scl/fi/r1mjldv154v0uta8lrbe2/stock_opname.MP4?rlkey=6811onpjkspv08hbmudh20wfz&st=iubrnh8a&dl=0',
    ],
    [
        'title' => 'Pos Kasir Manualan',
        'url'   => 'https://www.dropbox.com/scl/fi/fjecy15w0p08xke3ob5z3/pos_manualan.MP4?rlkey=0ryixjolk2ik5vh2puiasd53l&st=074l9iwz&dl=0',
    ],
    [
        'title' => 'Laporan Sales Harian',
        'url'   => 'https://www.dropbox.com/scl/fi/zhv41uu9zihagppngtzyx/laporan_sales.MP4?rlkey=yxypyofu8wj4k7i5f8zov334a&st=1gw3enhq&dl=0',
    ],
    [
        'title' => 'Sales Paling Murah',
        'url'   => 'https://www.dropbox.com/scl/fi/oz2tew59sc84gy3hrftso/laporan_palmur.MP4?rlkey=ogwknk80qqlcmadd71zy2xphj&st=vrgj6ymu&dl=0',
    ],
];

function toDropboxRawUrl(string $url): string
{
    $parts = parse_url(trim($url));
    if ($parts === false || empty($parts['host'])) {
        return $url;
    }

    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    $query['raw'] = '1';
    unset($query['dl']);

    return ($parts['scheme'] ?? 'https') . '://' . $parts['host'] . ($parts['path'] ?? '') . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

$playlist = array_map(fn($v, $i) => [
    'index'     => $i,
    'title'     => $v['title'],
    'rawUrl'    => $v['url'],
    'streamUrl' => toDropboxRawUrl($v['url']),
], $videos, array_keys($videos));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Tutorial</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600&family=Source+Serif+4:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #faf9f5;
            --card-bg: #ffffff;
            --border: #e8e6dc;
            --border-strong: #d6d3c4;
            --text-main: #29261b;
            --text-sub: #6f6d63;
            --accent: #c96442;
            --accent-soft: #f4e9e2;
            --item-hover: #f5f4ee;
            --shadow: 0 2px 8px rgba(41, 38, 27, 0.05);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg-color: #262624;
                --card-bg: #30302e;
                --border: #3d3d3a;
                --border-strong: #52514d;
                --text-main: #f0eee6;
                --text-sub: #a8a69b;
                --accent: #d97757;
                --accent-soft: #3d332e;
                --item-hover: #353532;
                --shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-color);
            color: var(--text-main);
            padding: 20px 16px 32px;
            line-height: 1.45;
        }

        .wrap {
            max-width: 880px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .switcher {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .video-btn {
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 5px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            color: var(--text-main);
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: background-color 0.16s ease, border-color 0.16s ease, color 0.16s ease, transform 0.12s ease;
        }

        .video-btn:hover {
            background: var(--item-hover);
            border-color: var(--border-strong);
        }

        .video-btn:active {
            transform: translateY(1px);
        }

        .video-btn:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        .video-btn-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-sub);
        }

        .video-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--border-strong);
            flex-shrink: 0;
            transition: background-color 0.16s ease;
        }

        .video-btn.is-active {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
        }

        .video-btn.is-active .video-btn-top {
            color: var(--accent);
        }

        .video-btn.is-active .video-dot {
            background: var(--accent);
        }

        .video-btn.is-loading .video-dot {
            animation: pulseDot 1s ease-in-out infinite;
        }

        .player-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .stage {
            position: relative;
            aspect-ratio: 16 / 9;
            background: #141413;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .placeholder,
        .loading-overlay,
        .error-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            text-align: center;
            z-index: 2;
        }

        .placeholder {
            color: #a8a69b;
            font-size: 13px;
            background: #141413;
        }

        .loading-overlay {
            background: rgba(20, 20, 19, 0.72);
            backdrop-filter: blur(2px);
            color: #f0eee6;
            font-size: 13px;
            font-weight: 500;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.18s ease;
            z-index: 3;
        }

        .stage.is-loading .loading-overlay {
            opacity: 1;
            pointer-events: auto;
        }

        .spinner {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            border: 3px solid rgba(240, 238, 230, 0.22);
            border-top-color: var(--accent);
            animation: spin 0.78s linear infinite;
        }

        .loading-sub {
            font-size: 11.5px;
            color: #a8a69b;
        }

        .error-overlay {
            background: #141413;
            color: #f0eee6;
            font-size: 13px;
            z-index: 4;
        }

        .error-actions {
            display: flex;
            gap: 8px;
            margin-top: 4px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .mini-btn {
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-strong);
            background: var(--card-bg);
            color: var(--text-main);
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .mini-btn.primary {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
        }

        .is-hidden { display: none !important; }

        video {
            width: 100%;
            height: 100%;
            display: none;
            object-fit: contain;
            background: #141413;
        }

        video.is-ready { display: block; }

        .player-footer {
            padding: 13px 16px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 17px;
            font-weight: 600;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--item-hover);
            color: var(--text-sub);
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .status-badge.is-loading {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
        }

        .status-spinner {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            border: 2px solid currentColor;
            border-right-color: transparent;
            animation: spin 0.75s linear infinite;
            display: none;
        }

        .status-badge.is-loading .status-spinner {
            display: inline-block;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.35; transform: scale(0.75); }
        }

        @media (max-width: 720px) {
            .switcher { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .player-footer { align-items: flex-start; flex-direction: column; gap: 8px; }
            .title { white-space: normal; }
        }
    </style>
</head>
<body>
    <main class="wrap">
        <div class="switcher" role="tablist" aria-label="Daftar video tutorial">
            <?php foreach ($playlist as $v): ?>
                <button
                    type="button"
                    role="tab"
                    class="video-btn"
                    data-index="<?= $v['index'] ?>"
                    aria-selected="false"
                >
                    <span class="video-btn-top">
                        <span><?= sprintf('%02d', $v['index'] + 1) ?></span>
                        <span class="video-dot" aria-hidden="true"></span>
                    </span>
                    <span><?= htmlspecialchars($v['title']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <section class="player-card">
            <div class="stage" id="stage">
                <div class="placeholder" id="placeholder">Pilih salah satu video tutorial di atas</div>

                <div class="loading-overlay" id="loadingOverlay" aria-live="polite">
                    <div class="spinner" aria-hidden="true"></div>
                    <div id="loadingText">Memuat video...</div>
                    <div class="loading-sub" id="loadingSub">Menghubungkan ke sumber video</div>
                </div>

                <div class="error-overlay is-hidden" id="errorOverlay" role="alert">
                    <div>Video gagal dimuat atau sedang tidak tersedia.</div>
                    <div class="error-actions">
                        <button type="button" class="mini-btn primary" id="retryBtn">Coba Lagi</button>
                        <a class="mini-btn" id="externalLink" href="#" target="_blank" rel="noopener noreferrer">Buka di Dropbox</a>
                    </div>
                </div>

                <video id="videoPlayer" controls preload="none" playsinline></video>
            </div>

            <div class="player-footer">
                <div class="title" id="playerTitle">Video Tutorial</div>
                <div class="status-badge" id="statusBadge">
                    <span class="status-spinner" aria-hidden="true"></span>
                    <span id="statusText">Menunggu</span>
                </div>
            </div>
        </section>
    </main>

    <script>
        const PLAYLIST = <?= json_encode($playlist, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        const buttons = document.querySelectorAll('.video-btn');
        const stage = document.getElementById('stage');
        const placeholder = document.getElementById('placeholder');
        const loadingOverlay = document.getElementById('loadingOverlay');
        const loadingText = document.getElementById('loadingText');
        const loadingSub = document.getElementById('loadingSub');
        const errorOverlay = document.getElementById('errorOverlay');
        const retryBtn = document.getElementById('retryBtn');
        const externalLink = document.getElementById('externalLink');
        const player = document.getElementById('videoPlayer');
        const titleEl = document.getElementById('playerTitle');
        const statusBadge = document.getElementById('statusBadge');
        const statusText = document.getElementById('statusText');

        let currentItem = null;

        function setLoading(active, mainText = 'Memuat video...', subText = 'Menyiapkan stream') {
            stage.classList.toggle('is-loading', active);
            loadingText.textContent = mainText;
            loadingSub.textContent = subText;
            statusBadge.classList.toggle('is-loading', active);
            statusText.textContent = active ? 'Memuat...' : statusText.textContent;

            buttons.forEach((btn) => {
                const isSelected = currentItem && Number(btn.dataset.index) === currentItem.index;
                btn.classList.toggle('is-loading', active && isSelected);
                btn.setAttribute('aria-busy', String(active && isSelected));
            });
        }

        function setStatus(label, isLoading = false) {
            statusText.textContent = label;
            statusBadge.classList.toggle('is-loading', isLoading);
        }

        function loadVideo(item) {
            if (!item) return;
            currentItem = item;

            buttons.forEach((b, i) => {
                const active = i === item.index;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', String(active));
            });

            titleEl.textContent = item.title;
            externalLink.href = item.rawUrl;
            placeholder.classList.add('is-hidden');
            errorOverlay.classList.add('is-hidden');
            player.classList.add('is-ready');

            setLoading(true, 'Memuat video...', item.title);

            player.pause();
            player.src = item.streamUrl;
            player.load();
            player.play().catch(() => {
                // Autoplay bisa diblokir browser; kontrol tetap tersedia
            });
        }

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const item = PLAYLIST[Number(btn.dataset.index)];
                loadVideo(item);
            });
        });

        retryBtn.addEventListener('click', () => {
            if (currentItem) loadVideo(currentItem);
        });

        player.addEventListener('loadstart', () => {
            if (!currentItem) return;
            errorOverlay.classList.add('is-hidden');
            setLoading(true, 'Memuat video...', 'Menghubungkan ke server');
        });

        player.addEventListener('waiting', () => {
            setLoading(true, 'Buffering...', 'Menunggu data video');
        });

        player.addEventListener('seeking', () => {
            setLoading(true, 'Melompat ke bagian video...', 'Memuat frame');
        });

        player.addEventListener('canplay', () => {
            setLoading(false);
            setStatus('Siap', false);
        });

        player.addEventListener('playing', () => {
            setLoading(false);
            setStatus('Diputar', false);
        });

        player.addEventListener('pause', () => {
            if (!stage.classList.contains('is-loading') && errorOverlay.classList.contains('is-hidden')) {
                setStatus('Dijeda', false);
            }
        });

        player.addEventListener('ended', () => {
            setLoading(false);
            setStatus('Selesai', false);
        });

        player.addEventListener('error', () => {
            if (!player.src) return;
            setLoading(false);
            setStatus('Gagal', false);
            errorOverlay.classList.remove('is-hidden');
        });
    </script>
</body>
</html>