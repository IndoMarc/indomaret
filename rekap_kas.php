<?php
// =========================================================================
// KONFIGURASI ENDPOINT API / SCRIPT
// =========================================================================
$API_URLS = [
    'rekap-anak'  => 'http://192.168.137.1:3000/api/rekap-anak',
    'rekap-induk' => 'http://192.168.137.1:3000/api/rekap-induk',
];

function fetchJsonViaCurl(string $url, string $method = 'GET', $postData = null, int $timeout = 15): array
{
    $ch = curl_init($url);
    $headers = [
        'Accept: application/json',
    ];

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
    ];

    if ($postData !== null) {
        $payload = is_string($postData) ? $postData : json_encode($postData);
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_POSTFIELDS] = $payload;
    }

    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return [
            'httpCode' => 500,
            'body'     => [
                'success' => false,
                'message' => 'Gagal menghubungi API: ' . $error,
            ],
        ];
    }

    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'httpCode' => 500,
            'body'     => [
                'success' => false,
                'message' => 'Respons bukan JSON yang valid',
                'raw'     => $response,
            ],
        ];
    }

    return [
        'httpCode' => $httpCode ?: 200,
        'body'     => $decoded,
    ];
}

// =========================================================================
// ROUTER AJAX / API
// =========================================================================
if (isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'];

    if ($action === 'rekap-anak' || $action === 'rekap-induk') {
        $result = fetchJsonViaCurl($API_URLS[$action], 'GET');
        http_response_code($result['httpCode']);
        echo json_encode($result['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'run-script' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);
        $scriptName = isset($input['script']) ? basename((string) $input['script']) : '';

        $allowedScripts = ['update.bat'];
        if (!in_array($scriptName, $allowedScripts, true)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Script tidak diizinkan',
            ]);
            exit;
        }

        $runUrl = 'http://192.168.137.1:3000/run/' . rawurlencode($scriptName);
        $result = fetchJsonViaCurl($runUrl, 'POST', ['script' => $scriptName], 30);

        http_response_code($result['httpCode']);
        echo json_encode($result['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Action tidak ditemukan']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rekap Kas POS.Net</title>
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
            --success-color: #10b981;
            --error-color: #ef4444;
            --bottom-nav-height: 64px;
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
            min-height: 100vh;
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 16px calc(var(--bottom-nav-height) + 24px) 16px;
        }

        /* TAB NAVIGASI UTAMA (BOTTOM NAVIGATION) */
        .tabs-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: var(--bottom-nav-height);
            background: var(--card-bg);
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: space-around;
            align-items: center;
            z-index: 100;
            box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.06);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding-bottom: env(safe-area-inset-bottom);
        }

        .tab-btn {
            flex: 1;
            height: 100%;
            border: none;
            background: transparent;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-sub);
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: all 0.2s ease;
            outline: none;
            position: relative;
        }

        .tab-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 20%;
            right: 20%;
            height: 3px;
            background: transparent;
            border-radius: 0 0 4px 4px;
            transition: background 0.2s ease;
        }

        .tab-btn:hover {
            color: var(--text-main);
        }

        .tab-btn.active {
            color: var(--accent);
        }

        .tab-btn.active::before {
            background: var(--accent);
        }

        .tab-btn svg {
            width: 20px;
            height: 20px;
            stroke-width: 2;
        }

        .tab-content {
            display: none;
            width: 100%;
            max-width: 1000px;
        }

        .tab-content.active {
            display: block;
        }

        /* CARD CONTAINER */
        .card-container {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            width: 100%;
            border: 1px solid var(--border);
        }

        /* TOMBOL UTAMA & UPDATE */
        .button-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: var(--item-bg);
            border: 1px solid var(--border);
            text-align: left;
            text-decoration: none;
            width: 100%;
            outline: none;
            color: var(--text-main);
        }

        .btn-content {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .btn-title {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--text-main);
            transition: color 0.2s ease;
        }

        .btn svg.icon {
            width: 20px;
            height: 20px;
            color: var(--accent);
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }

        .btn:hover {
            border-color: var(--accent);
            background-color: var(--accent-soft);
        }

        .btn:hover .btn-title {
            color: var(--accent);
        }

        .arrow-icon {
            width: 14px;
            height: 14px;
            color: var(--text-sub);
            opacity: 0;
            transform: translateX(-5px);
            transition: all 0.2s ease;
        }

        .btn:hover .arrow-icon {
            opacity: 1;
            transform: translateX(0);
            color: var(--accent);
        }

        .btn:hover svg.icon {
            transform: scale(1.05);
        }

        #status {
            margin-top: 18px;
            text-align: center;
            font-weight: 500;
            font-size: 13px;
            min-height: 20px;
        }

        .status-loading { color: var(--accent); }
        .status-success { color: var(--success-color); }
        .status-error { color: var(--error-color); }

        /* KONTROL BARIS & FILTER */
        .controls {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .input-group {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            color: var(--text-sub);
            flex: 1;
            min-width: 160px;
        }

        .input-group select,
        .btn-refresh {
            padding: 8px 12px;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            font-size: 13px;
            background: var(--bg-color);
            color: var(--text-main);
            outline: none;
            font-family: inherit;
        }

        .input-group select {
            flex: 1;
        }

        .btn-refresh {
            background-color: var(--accent);
            color: #ffffff;
            border-color: var(--accent);
            cursor: pointer;
            font-weight: 600;
            transition: background 0.18s ease;
            white-space: nowrap;
        }

        .btn-refresh:hover {
            background-color: var(--accent-hover);
        }

        /* TABEL REKAP KAS */
        .table-wrapper {
            max-height: 400px;
            overflow: auto;
            border: 1px solid var(--border);
            border-radius: 8px;
            -webkit-overflow-scrolling: touch;
        }

        .rekap-table {
            border-collapse: collapse;
            width: 100%;
            position: relative;
            min-width: 600px;
        }

        .rekap-table thead th {
            position: sticky;
            top: 0;
            background-color: var(--accent);
            color: #ffffff;
            z-index: 10;
            border: 1px solid var(--accent-hover);
            font-size: 11.5px;
            letter-spacing: 0.3px;
        }

        .rekap-table th,
        .rekap-table td {
            padding: 9px 6px;
            text-align: center;
            border: 1px solid var(--border);
            font-size: 12px;
        }

        .rekap-table tbody tr:hover {
            background-color: var(--item-hover);
        }

        .btn-detail {
            background-color: var(--accent-soft);
            color: var(--accent);
            border: 1px solid var(--accent);
            padding: 4px 8px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
            transition: all 0.18s ease;
        }

        .btn-detail:hover {
            background-color: var(--accent);
            color: #ffffff;
        }

        /* PANEL KALKULASI MOBILE RESPONSIF */
        .calculation-panel {
            margin-top: 18px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        .input-row {
            display: flex;
            gap: 12px;
            justify-content: center;
            width: 100%;
            flex-wrap: wrap;
        }

        .calc-input-group {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 130px;
        }

        .calc-input-group label {
            font-size: 10.5px;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--text-sub);
            text-transform: uppercase;
        }

        .calc-input-group input {
            padding: 8px 10px;
            border: 1px solid var(--border-strong);
            border-radius: 6px;
            text-align: right;
            font-size: 13px;
            background: var(--bg-color);
            color: var(--text-main);
            outline: none;
            font-family: inherit;
            width: 100%;
        }

        .calc-input-group input:focus {
            border-color: var(--accent);
        }

        .summary-box {
            background: var(--sidebar-bg);
            color: var(--text-main);
            padding: 14px 20px;
            border-radius: 12px;
            text-align: center;
            width: 100%;
            max-width: 380px;
            border: 1px solid var(--border-strong);
        }

        .summary-box span {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-sub);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-box h3 {
            margin: 4px 0 0 0;
            color: var(--accent);
            font-size: 24px;
            font-family: 'Source Serif 4', Georgia, serif;
            font-weight: 600;
        }

        /* MODAL POPUP DETAIL */
        .modal {
            display: none;
            position: fixed;
            z-index: 200;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: var(--overlay-bg);
        }

        .modal-content {
            background: var(--card-bg);
            color: var(--text-main);
            margin: 10% auto;
            padding: 20px;
            width: 92%;
            max-width: 650px;
            border-radius: 14px;
            position: relative;
            max-height: 80vh;
            overflow-y: auto;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }

        .close {
            position: absolute;
            right: 16px;
            top: 12px;
            cursor: pointer;
            font-size: 22px;
            color: var(--text-sub);
        }

        .close:hover {
            color: var(--text-main);
        }

        .sub-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        .sub-table th {
            background: var(--sidebar-bg);
            font-size: 11px;
            color: var(--text-main);
            padding: 8px;
            border: 1px solid var(--border);
        }

        .sub-table td {
            padding: 7px;
            border: 1px solid var(--border);
            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 480px) {
            body {
                padding: 12px 12px calc(var(--bottom-nav-height) + 16px) 12px;
            }

            .card-container {
                padding: 16px;
            }

            .input-row {
                flex-direction: column;
                gap: 10px;
            }

            .calc-input-group {
                width: 100%;
            }

            .tab-btn {
                font-size: 11px;
            }

            .tab-btn svg {
                width: 18px;
                height: 18px;
            }
        }
    </style>
</head>
<body>

    <!-- Tab 1: Update Data -->
    <div id="tab-main" class="tab-content active">
        <div class="card-container">
            <div class="button-list">
                <button class="btn" onclick="runScript('update.bat')">
                    <div class="btn-content">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M23 4v6h-6M1 20v-6h6M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                        <span class="btn-title">Update Data Kas</span>
                    </div>
                    <svg class="arrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </button>
            </div>

            <div id="status"></div>
        </div>
    </div>

    <!-- Tab 2: Rekap Kas Anak -->
    <div id="tab-anak" class="tab-content">
        <div class="card-container">
            <div class="controls">
                <div class="input-group">
                    <label for="shiftFilter-anak">Shift :</label>
                    <select id="shiftFilter-anak" onchange="renderTable('anak', this.value)">
                        <option value="all">Semua</option>
                    </select>
                </div>
                <button class="btn-refresh" onclick="loadRekapData('anak', true)">Muat Ulang</button>
            </div>

            <div class="table-wrapper">
                <table class="rekap-table" id="mainTable-anak">
                    <thead>
                        <tr>
                            <th>WAKTU TRX</th>
                            <th>SHIFT</th>
                            <th>STRUK</th>
                            <th>TOTAL BELANJA</th>
                            <th>UANG TUNAI</th>
                            <th>KEMBALIAN</th>
                            <th>DETAIL ITEM</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="7">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="calculation-panel">
                <div class="input-row">
                    <div class="calc-input-group">
                        <label for="inSetoran-anak">Setoran Sales</label>
                        <input type="text" id="inSetoran-anak" placeholder="Rp 0" oninput="formatCurrency(this, 'anak')">
                    </div>
                    <div class="calc-input-group">
                        <label for="inCashout-anak">Cashout F2 / Debit</label>
                        <input type="text" id="inCashout-anak" placeholder="Rp 0" oninput="formatCurrency(this, 'anak')">
                    </div>
                    <div class="calc-input-group">
                        <label for="inSuspect-anak">BA Suspect PLN / Pulsa</label>
                        <input type="text" id="inSuspect-anak" placeholder="Rp 0" oninput="formatCurrency(this, 'anak')">
                    </div>
                </div>

                <div class="summary-box">
                    <span>Total Input Aktual Kas</span>
                    <h3 id="netCashDisplay-anak">Rp 0</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 3: Rekap Kas Induk -->
    <div id="tab-induk" class="tab-content">
        <div class="card-container">
            <div class="controls">
                <div class="input-group">
                    <label for="shiftFilter-induk">Shift :</label>
                    <select id="shiftFilter-induk" onchange="renderTable('induk', this.value)">
                        <option value="all">Semua</option>
                    </select>
                </div>
                <button class="btn-refresh" onclick="loadRekapData('induk', true)">Muat Ulang</button>
            </div>

            <div class="table-wrapper">
                <table class="rekap-table" id="mainTable-induk">
                    <thead>
                        <tr>
                            <th>WAKTU TRX</th>
                            <th>SHIFT</th>
                            <th>STRUK</th>
                            <th>TOTAL BELANJA</th>
                            <th>UANG TUNAI</th>
                            <th>KEMBALIAN</th>
                            <th>DETAIL ITEM</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="7">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="calculation-panel">
                <div class="input-row">
                    <div class="calc-input-group">
                        <label for="inSetoran-induk">Setoran Sales</label>
                        <input type="text" id="inSetoran-induk" placeholder="Rp 0" oninput="formatCurrency(this, 'induk')">
                    </div>
                    <div class="calc-input-group">
                        <label for="inCashout-induk">Cashout F2 / Debit</label>
                        <input type="text" id="inCashout-induk" placeholder="Rp 0" oninput="formatCurrency(this, 'induk')">
                    </div>
                    <div class="calc-input-group">
                        <label for="inSuspect-induk">BA Suspect PLN / Pulsa</label>
                        <input type="text" id="inSuspect-induk" placeholder="Rp 0" oninput="formatCurrency(this, 'induk')">
                    </div>
                </div>

                <div class="summary-box">
                    <span>Total Input Aktual Kas</span>
                    <h3 id="netCashDisplay-induk">Rp 0</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTTOM NAVIGATION (TAB DI BAWAH UNTUK MOBILE & DESKTOP) -->
    <nav class="tabs-nav">
        <button class="tab-btn active" onclick="switchTab('tab-main', this)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
            <span>Update Data</span>
        </button>
        <button class="tab-btn" onclick="switchTab('tab-anak', this)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01"/><path d="M18 12h.01"/></svg>
            <span>Kas Anak</span>
        </button>
        <button class="tab-btn" onclick="switchTab('tab-induk', this)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Kas Induk</span>
        </button>
    </nav>

    <!-- Modal Detail Item -->
    <div id="itemModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h4 id="modalTitle" style="margin-bottom: 12px; font-size: 15px;">DETAIL ITEM</h4>
            <div id="modalBody"></div>
        </div>
    </div>

    <script>
        const rekapState = {
            anak: {
                allData: [],
                prodMaster: {},
                rawNetCash: 0,
                loaded: false,
                action: 'rekap-anak'
            },
            induk: {
                allData: [],
                prodMaster: {},
                rawNetCash: 0,
                loaded: false,
                action: 'rekap-induk'
            }
        };

        const formatIDR = (val) => "Rp " + Math.round(val || 0).toLocaleString('id-ID');

        function switchTab(tabId, element) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));

            document.getElementById(tabId).classList.add('active');
            element.classList.add('active');

            if (tabId === 'tab-anak' && !rekapState.anak.loaded) {
                loadRekapData('anak');
            } else if (tabId === 'tab-induk' && !rekapState.induk.loaded) {
                loadRekapData('induk');
            }
        }

        async function runScript(name) {
            const status = document.getElementById('status');
            status.className = "status-loading";
            status.innerText = "Memproses " + name + "...";

            try {
                const res = await fetch('?action=run-script', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ script: name })
                });
                const data = await res.json();

                if (data.success) {
                    status.className = "status-success";
                    status.innerText = "✓ Berhasil menjalankan " + name;
                    rekapState.anak.loaded = false;
                    rekapState.induk.loaded = false;
                } else {
                    status.className = "status-error";
                    status.innerText = "✕ Gagal: " + (data.message || 'Terjadi kesalahan');
                }
            } catch (err) {
                status.className = "status-error";
                status.innerText = "Gagal Menjalankan Script";
            }
        }

        async function loadRekapData(key, force = false) {
            const state = rekapState[key];
            const tbody = document.querySelector(`#mainTable-${key} tbody`);

            if (state.loaded && !force) return;

            tbody.innerHTML = '<tr><td colspan="7">Memuat data...</td></tr>';

            try {
                const response = await fetch(`?action=${state.action}`);
                const data = await response.json();

                state.prodMaster = {};
                if (data.csvData) {
                    const lines = data.csvData.split('\n');
                    const headers = lines[0].split('|').map(h => h.trim().toUpperCase());
                    const pIdx = headers.indexOf('PLUMD');
                    const sIdx = headers.indexOf('SINGKATAN');

                    if (pIdx !== -1 && sIdx !== -1) {
                        lines.slice(1).forEach(line => {
                            const cols = line.split('|');
                            if (cols.length > Math.max(pIdx, sIdx)) {
                                state.prodMaster[cols[pIdx].trim()] = cols[sIdx].trim();
                            }
                        });
                    }
                }

                if (data.logData) {
                    parseLog(key, data.logData);
                    updateShiftDropdown(key);
                    renderTable(key, 'all');
                } else {
                    tbody.innerHTML = `<tr><td colspan="7">${data.message || 'Data log kosong'}</td></tr>`;
                }

                state.loaded = true;
            } catch (err) {
                console.error("Gagal memuat data:", err);
                tbody.innerHTML = '<tr><td colspan="7">Gagal memuat data dari server</td></tr>';
            }
        }

        function parseLog(key, text) {
            const state = rekapState[key];
            state.allData = [];
            const blocks = text.split(/Proses SQLite DOCNO\s*:/g);

            blocks.forEach(block => {
                if (!block.trim()) return;

                const time = block.match(/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/);
                const shift = block.match(/Shift:\s*(\d+)/);
                const doc = block.match(/DocNo:\s*(\d+)/);
                const total = block.match(/Total Belanja.*:\s*(\d+)/);
                const tunai = block.match(/Tunai.*:\s*(\d+)/);
                const kembali = block.match(/Kembali.*:\s*(\d+)/);

                if (shift && doc && total && tunai && kembali) {
                    let regs = [], hads = [];
                    const rEx = /ProsesToSQLMTran Insert (\d+) (\d+) Selesai/g;
                    const hEx = /ProsesToSQLMTran Insert II (\d+) (\d+) \(Barang Hadiah\) Selesai/g;
                    let m;
                    while ((m = rEx.exec(block)) !== null) {
                        regs.push({ p: m[1], q: m[2], s: state.prodMaster[m[1]] || m[1] });
                    }
                    while ((m = hEx.exec(block)) !== null) {
                        hads.push({ p: m[1], q: m[2], s: state.prodMaster[m[1]] || m[1] });
                    }

                    state.allData.push({
                        time: time ? time[1] : '-',
                        shift: shift[1],
                        strukFull: doc[1],
                        strukShort: doc[1].slice(-4),
                        total: parseInt(total[1], 10),
                        tunai: parseInt(tunai[1], 10),
                        kembali: parseInt(kembali[1], 10),
                        regs,
                        hads
                    });
                }
            });
        }

        function renderTable(key, filter) {
            const state = rekapState[key];
            const tbody = document.querySelector(`#mainTable-${key} tbody`);
            tbody.innerHTML = '';

            let tT = 0, tK = 0;
            const filtered = filter === 'all'
                ? state.allData
                : state.allData.filter(d => d.shift === filter);

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7">Tidak ada data transaksi</td></tr>';
            } else {
                filtered.forEach((d, idx) => {
                    tT += d.tunai;
                    tK += d.kembali;
                    tbody.innerHTML += `
                        <tr>
                            <td>${d.time}</td>
                            <td>${d.shift}</td>
                            <td>${d.strukShort}</td>
                            <td>${formatIDR(d.total)}</td>
                            <td>${formatIDR(d.tunai)}</td>
                            <td>${formatIDR(d.kembali)}</td>
                            <td><button class="btn-detail" onclick="showPop('${key}', ${idx}, '${filter}')">Lihat Item</button></td>
                        </tr>`;
                });
            }

            state.rawNetCash = tT - tK;
            calculateFinal(key);
        }

        function formatCurrency(input, key) {
            const value = input.value.replace(/[^0-9]/g, "");
            input.value = value ? "Rp " + parseInt(value, 10).toLocaleString('id-ID') : "";
            calculateFinal(key);
        }

        function calculateFinal(key) {
            const state = rekapState[key];
            const getVal = (id) => parseInt((document.getElementById(id).value || '').replace(/[^0-9]/g, "") || 0, 10);
            const finalNet = state.rawNetCash
                - getVal(`inSetoran-${key}`)
                - getVal(`inCashout-${key}`)
                - getVal(`inSuspect-${key}`);
            document.getElementById(`netCashDisplay-${key}`).innerText = formatIDR(finalNet);
        }

        function updateShiftDropdown(key) {
            const state = rekapState[key];
            const select = document.getElementById(`shiftFilter-${key}`);
            const shifts = [...new Set(state.allData.map(d => d.shift))].sort();
            select.innerHTML = '<option value="all">Semua</option>';
            shifts.forEach(s => {
                select.innerHTML += `<option value="${s}">Shift ${s}</option>`;
            });
        }

        function showPop(key, index, filter) {
            const state = rekapState[key];
            const filtered = filter === 'all'
                ? state.allData
                : state.allData.filter(d => d.shift === filter);
            const data = filtered[index];
            if (!data) return;

            document.getElementById('modalTitle').innerText = "Struk : " + data.strukFull;
            let h = '<strong>Reguler :</strong><table class="sub-table"><tr><th>PLU</th><th>NAMA PRODUK</th><th>QTY</th></tr>';
            h += data.regs.map(i => `<tr><td>${i.p}</td><td>${i.s}</td><td>${i.q}</td></tr>`).join('') || '<tr><td colspan="3">-</td></tr>';
            h += '</table><br><strong>Hadiah :</strong><table class="sub-table"><tr><th>PLU</th><th>NAMA PRODUK</th><th>QTY</th></tr>';
            h += data.hads.map(i => `<tr><td>${i.p}</td><td>${i.s}</td><td>${i.q}</td></tr>`).join('') || '<tr><td colspan="3">-</td></tr>';
            h += '</table>';

            document.getElementById('modalBody').innerHTML = h;
            document.getElementById('itemModal').style.display = "block";
        }

        function closeModal() {
            document.getElementById('itemModal').style.display = "none";
        }

        window.onclick = (e) => {
            if (e.target.className === 'modal') closeModal();
        };
    </script>
</body>
</html>