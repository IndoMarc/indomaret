<?php
require_once __DIR__ . '/auth_toko.php';
requireStoreLogin('Stock Opname');

$kode_toko = $_SESSION['kode_toko'];
$nama_toko = $_SESSION['nama_toko'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_db') {
    header('Content-Type: application/json');

    try {
        $pdo = getDbConnection();
        if (!$pdo) {
            throw new Exception('Koneksi database gagal.');
        }

        $items = isset($_POST['items']) ? json_decode($_POST['items'], true) : [];
        $account = isset($_POST['account']) ? $_POST['account'] : 'SSL';

        if (empty($items)) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada data item untuk diupload.']);
            exit;
        }

        $sql = "INSERT INTO hasil_stock_opname
                (kode_toko, akun, nama_rak, noshelf, kirikanan, plumd, deskripsi, harga, qty_lpp, stok_fisik, selisih, total_harga_selisih)
                VALUES
                (:kode_toko, :akun, :nama_rak, :noshelf, :kirikanan, :plumd, :deskripsi, :harga, :qty_lpp, :stok_fisik, :selisih, :total_harga_selisih)";

        $stmt = $pdo->prepare($sql);
        $pdo->beginTransaction();

        foreach ($items as $item) {
            $stmt->execute([
                ':kode_toko'           => $kode_toko,
                ':akun'                => $account,
                ':nama_rak'            => isset($item['nama_rak']) ? $item['nama_rak'] : '',
                ':noshelf'             => isset($item['noshelf']) ? $item['noshelf'] : '',
                ':kirikanan'           => isset($item['kirikanan']) ? $item['kirikanan'] : '',
                ':plumd'               => isset($item['plumd']) ? $item['plumd'] : '',
                ':deskripsi'           => isset($item['deskripsi']) ? $item['deskripsi'] : '',
                ':harga'               => isset($item['harga']) ? floatval($item['harga']) : 0,
                ':qty_lpp'             => isset($item['qty_lpp']) ? intval($item['qty_lpp']) : 0,
                ':stok_fisik'          => isset($item['stok_fisik']) ? intval($item['stok_fisik']) : 0,
                ':selisih'             => isset($item['selisih']) ? intval($item['selisih']) : 0,
                ':total_harga_selisih' => isset($item['total_harga_selisih']) ? floatval($item['total_harga_selisih']) : 0
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => "Data berhasil disimpan ke database MySQL untuk toko {$kode_toko}!"]);

    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Gagal DB: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>STOCK OPNAME - <?= htmlspecialchars($kode_toko . ' ' . $nama_toko) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        :root {
            --bg-color: #faf9f5;
            --card-bg: #ffffff;
            --border: #e8e6dc;
            --border-strong: #d6d3c4;
            --text-main: #29261b;
            --text-sub: #6f6d63;
            --accent: #c96442;
            --accent-hover: #b5573a;
            --accent-soft: #f4e9e2;
            --item-hover: #f5f4ee;
            --shadow: 0 1px 2px rgba(41, 38, 27, 0.04), 0 4px 16px rgba(41, 38, 27, 0.04);
            --footer-height: 44px;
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
                --accent-hover: #e48a6b;
                --accent-soft: #3d332e;
                --item-hover: #3a3a37;
                --shadow: 0 1px 2px rgba(0, 0, 0, 0.2), 0 4px 16px rgba(0, 0, 0, 0.2);
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-size: 14px; }
        html, body {
            height: 100%; width: 100%; overflow: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-color); color: var(--text-main);
        }

        .wrapper { position: fixed; top: 0; bottom: var(--footer-height); left: 0; right: 0; overflow: hidden; }
        footer.bottom-footer {
            height: var(--footer-height); background-color: var(--card-bg); border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center; padding: 4px 12px;
            position: fixed; bottom: 0; left: 0; right: 0; z-index: 1001;
        }
        .footer-menu-wrapper { width: 100%; max-width: 800px; display: flex; align-items: center; gap: 8px; }
        .footer-menu-label { font-size: 12px; font-weight: 600; color: var(--text-sub); white-space: nowrap; display: flex; align-items: center; gap: 5px; }
        .footer-menu-select {
            flex: 1; font-size: 13px; font-weight: 600; padding: 6px 10px;
            border: 1px solid var(--border-strong); border-radius: 8px; background-color: var(--bg-color); color: var(--text-main);
        }

        .content { height: 100%; padding: 4px; overflow-y: auto; overflow-x: hidden; max-width: 800px; margin: 0 auto; }
        .card { background: var(--card-bg); border-radius: 15px; box-shadow: var(--shadow); border: 1px solid var(--border); padding: 20px; width: 100%; margin-bottom: 16px; }
        .card-laporan { display: flex; flex-direction: column; height: 100%; min-height: 0; padding: 6px; margin-bottom: 0; background: var(--card-bg); border-radius: 10px; border: 1px solid var(--border); }

        .view-section { display: none; }
        .view-section.active { display: block; }
        #sectionLaporan.active, #sectionHasilAkhir.active { display: flex; flex-direction: column; height: 100%; min-height: 0; }

        .form-box { display: flex; flex-direction: column; gap: 12px; }
        .form-box label { font-size: 13px; font-weight: 600; }
        .textarea-plu {
            width: 100%; min-height: 150px; padding: 12px 14px; border: 1px solid var(--border-strong);
            border-radius: 10px; background: var(--bg-color); color: var(--text-main);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 14px; line-height: 1.5; resize: vertical;
        }
        .plu-summary-box { margin-top: 4px; padding: 10px 12px; border-radius: 10px; background: var(--bg-color); border: 1px solid var(--border); font-size: 12px; color: var(--text-sub); display: none; }

        .modis-buttons-panel { flex-shrink: 0; margin-bottom: 6px; padding: 8px; border: 1px solid var(--border); border-radius: 8px; background: var(--bg-color); }
        .modis-buttons-head { font-size: 12px; font-weight: 600; margin-bottom: 6px; }
        .modis-buttons-list { display: flex; flex-wrap: wrap; gap: 6px; }
        .btn-modis-pick {
            background: var(--card-bg); color: var(--text-main); border: 1px solid var(--border-strong);
            border-radius: 8px; padding: 8px 12px; font-size: 12px; font-weight: 600; cursor: pointer;
        }
        .btn-modis-pick:hover { border-color: var(--accent); background: var(--accent-soft); }

        .active-modis-bar {
            flex-shrink: 0; display: none; align-items: center; justify-content: space-between; gap: 8px;
            margin-bottom: 6px; padding: 7px 10px; border-radius: 8px; background: var(--accent-soft); border: 1px solid var(--border-strong);
        }
        .active-modis-title { font-size: 12px; font-weight: 600; color: var(--accent); }
        .btn-ganti-modis {
            background: var(--card-bg); color: var(--text-main); border: 1px solid var(--border-strong);
            border-radius: 7px; padding: 5px 10px; font-size: 12px; font-weight: 600; cursor: pointer;
        }

        .laporan-header-actions { display: flex; gap: 8px; margin-bottom: 6px; flex-shrink: 0; }
        .btn-laporan-action {
            flex: 1; background-color: var(--card-bg); color: var(--accent); border: 1px solid var(--border-strong);
            padding: 8px 12px; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }

        .search-box-container { margin-top: 6px; flex-shrink: 0; display: flex; gap: 6px; align-items: center; }
        .search-input-wrapper { position: relative; flex: 1; }
        .search-input { cursor: text; padding: 11px 14px 11px 38px; border-radius: 10px; border: 1px solid var(--border-strong); background: var(--bg-color); color: var(--text-main); width: 100%; }
        .search-icon-inside { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-sub); width: 18px; height: 18px; pointer-events: none; }
        .btn-scan-camera, .btn-refresh-search { background-color: var(--accent); color: white; border: none; padding: 11px 13px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; }

        .action-bar-hasil { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 6px; flex-shrink: 0; }
        .btn-copy-data, .btn-upload-db, .btn-reset-data { color: white; border: none; padding: 10px 14px; border-radius: 10px; cursor: pointer; font-size: 13px; font-weight: 500; display: flex; align-items: center; gap: 6px; }
        .btn-copy-data { background-color: var(--accent); }
        .btn-upload-db { background-color: #2e7d32; }
        .btn-reset-data { background-color: #d9534f; }

        .upload-card { max-width: 440px; margin: 12px auto; padding: 22px 18px; }
        .download-box { background-color: var(--bg-color); border: 1px solid var(--border); border-radius: 14px; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
        .download-box-head { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; }
        .wifi-note { font-size: 12px; color: var(--accent); font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center; }
        .btn-submit { background-color: var(--accent); color: white; border: none; padding: 12px; font-size: 14px; border-radius: 10px; cursor: pointer; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .upload-divider { display: flex; align-items: center; gap: 10px; margin: 16px 0; color: var(--text-sub); font-size: 12px; }
        .upload-divider::before, .upload-divider::after { content: ""; flex: 1; border-top: 1px solid var(--border); }
        .dropzone { position: relative; display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 22px 12px; text-align: center; color: var(--accent); border: 2px dashed var(--border-strong); border-radius: 14px; background: var(--bg-color); }
        .dropzone input[type="file"] { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .dropzone-title { color: var(--text-main); font-weight: 600; word-break: break-all; }
        .dropzone-sub { font-size: 12px; color: var(--text-sub); }

        .alert { padding: 10px 14px; font-size: 13px; border-radius: 10px; margin-bottom: 14px; display: none; }
        .alert-error { background-color: rgba(217, 83, 79, 0.1); color: #d9534f; border: 1px solid rgba(217, 83, 79, 0.3); }
        .alert-success { background-color: rgba(46, 125, 50, 0.1); color: #2e7d32; border: 1px solid rgba(46, 125, 50, 0.3); }
        .cache-info { font-size: 13px; background-color: var(--accent-soft); border: 1px solid var(--border-strong); padding: 10px 14px; border-radius: 10px; margin-bottom: 12px; display: none; }
        .cache-badge { display: inline-block; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px; margin-bottom: 4px; text-transform: uppercase; }
        .cache-badge-new { background-color: rgba(46, 125, 50, 0.15); color: #2e7d32; }
        .cache-badge-old { background-color: rgba(240, 173, 78, 0.15); color: #b07d12; }

        .table-responsive {
            width: 100%; flex: 1 1 auto; min-height: 160px;
            overflow-y: auto; overflow-x: auto; -webkit-overflow-scrolling: touch;
            border: 1px solid var(--border); border-radius: 6px; background: var(--card-bg);
        }

        table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12px; table-layout: fixed; }
        th, td { border-bottom: 1px solid var(--border); border-right: 1px solid var(--border); padding: 5px 3px; font-size: 12px; word-wrap: break-word; vertical-align: middle; }
        th:last-child, td:last-child { border-right: none; }
        th { background-color: var(--item-hover); color: var(--text-sub); font-weight: 600; position: sticky; top: 0; z-index: 10; font-size: 11px; padding: 7px 2px; text-align: center; }

        #tableBody td:nth-child(1), #sectionLaporan th:nth-child(1) { width: 14%; text-align: left; padding-left: 4px; }
        #tableBody td:nth-child(2), #sectionLaporan th:nth-child(2) { width: 16%; text-align: left; }
        #tableBody td:nth-child(3), #sectionLaporan th:nth-child(3) { width: 48%; text-align: left; }
        #tableBody td:nth-child(4), #sectionLaporan th:nth-child(4) { width: 8%; text-align: center; }
        #tableBody td:nth-child(5), #sectionLaporan th:nth-child(5) { width: 8%; text-align: center; }
        #tableBody td:nth-child(6), #sectionLaporan th:nth-child(6) { width: 6%; text-align: center; }

        #tableHasilAkhirBody td:nth-child(1), #tableHasilAkhirHeader th:nth-child(1) { width: 15%; text-align: left; }
        #tableHasilAkhirBody td:nth-child(2), #tableHasilAkhirHeader th:nth-child(2) { width: 15%; text-align: left; }
        #tableHasilAkhirBody td:nth-child(3), #tableHasilAkhirHeader th:nth-child(3) { width: 25%; text-align: left; }
        #tableHasilAkhirBody td:nth-child(4), #tableHasilAkhirHeader th:nth-child(4) { width: 15%; text-align: right; }
        #tableHasilAkhirBody td:nth-child(5), #tableHasilAkhirHeader th:nth-child(5) { width: 10%; text-align: center; }
        #tableHasilAkhirBody td:nth-child(6), #tableHasilAkhirHeader th:nth-child(6) { width: 20%; text-align: right; }

        #tableHasilAkhirFoot td { background-color: var(--item-hover); font-weight: 600; border-top: 1px solid var(--border); padding: 7px 3px; font-size: 11px; }

        tr.last-updated-row { background-color: var(--accent-soft) !important; }
        tr.history-row { border-bottom: 2px solid var(--border); }
        .td-history { padding: 2px 4px; background-color: var(--bg-color); text-align: left; font-size: 11px; color: var(--text-sub); }
        .badge-stok, .badge-stok-fisik, .badge-selisih { text-align: center; font-size: 12px; }
        .badge-selisih { font-weight: 600; }
        .badge-stok-fisik-clickable { cursor: pointer; padding: 2px !important; }
        .badge-stok-fisik-clickable span { display: inline-block; width: 100%; padding: 5px 0; border: 1px solid var(--border-strong); border-radius: 6px; background-color: var(--card-bg); font-weight: 600; color: var(--accent); }
        .badge-selisih-negatif { color: #d9534f !important; }
        .badge-selisih-positif { color: #2e7d32 !important; }

        .modal-overlay { position: fixed; inset: 0; background-color: rgba(41, 38, 27, 0.45); display: none; align-items: center; justify-content: center; z-index: 2000; padding: 16px; }
        .modal-overlay.active { display: flex; }
        .modal-card { background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border); width: 100%; max-width: 340px; padding: 20px; display: flex; flex-direction: column; gap: 14px; }
        .modal-img-container { width: 100%; height: 140px; display: flex; align-items: center; justify-content: center; background-color: var(--bg-color); border-radius: 10px; overflow: hidden; border: 1px solid var(--border); }
        .modal-img-container img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .modal-header { border-bottom: 1px solid var(--border); padding-bottom: 10px; }
        .modal-item-title { font-family: 'Source Serif 4', Georgia, serif; font-size: 16px; font-weight: 500; color: var(--accent); }
        .modal-item-desc { font-size: 12px; color: var(--text-sub); margin-top: 4px; }
        .modal-body { display: flex; flex-direction: column; gap: 12px; }
        .modal-input { font-size: 20px; font-weight: 600; padding: 10px 12px; border: 1px solid var(--border-strong); border-radius: 10px; background: var(--bg-color); width: 100%; text-align: center; color: var(--text-main); }
        .numpad-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .btn-num { background-color: var(--item-hover); color: var(--text-main); border: 1px solid var(--border); border-radius: 10px; padding: 12px 0; font-size: 16px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .btn-num-del { background-color: rgba(217, 83, 79, 0.1); color: #d9534f; }
        .btn-num-clear { background-color: rgba(240, 173, 78, 0.1); color: #f0ad4e; }
        .modal-action-btns { display: flex; gap: 10px; }
        .btn-action-modal { flex: 1; padding: 11px; border: none; border-radius: 10px; font-size: 13px; font-weight: 600; color: white; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; }
        .btn-minus { background-color: #d9534f; }
        .btn-plus { background-color: #2e7d32; }
        .btn-close-modal { background-color: transparent; color: var(--text-main); border: 1px solid var(--border-strong); padding: 10px; border-radius: 10px; cursor: pointer; }
        #scannerContainer { width: 100%; max-width: 280px; margin: 0 auto; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); }

        .toast-notification { position: fixed; top: 16px; right: 16px; z-index: 3000; padding: 12px 18px; border-radius: 12px; background: var(--card-bg); border: 1px solid var(--border-strong); font-size: 13px; font-weight: 500; transform: translateY(-20px); opacity: 0; transition: all 0.3s ease; pointer-events: none; }
        .toast-notification.show { transform: translateY(0); opacity: 1; }
        .toast-success { border-color: #2e7d32; color: #2e7d32; background-color: rgba(46, 125, 50, 0.08); }
        .toast-error { border-color: #d9534f; color: #d9534f; background-color: rgba(217, 83, 79, 0.08); }

        .loading-overlay { position: fixed; inset: 0; background-color: rgba(41, 38, 27, 0.5); display: none; flex-direction: column; align-items: center; justify-content: center; z-index: 9999; color: #ffffff; }
        .loading-overlay.active { display: flex; }
        .spinner { width: 42px; height: 42px; border: 4px solid rgba(255, 255, 255, 0.2); border-top: 4px solid var(--accent); border-radius: 50%; animation: spin 0.8s linear infinite; margin-bottom: 12px; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>

    <div class="wrapper">
        <main class="content" id="mainContent">

            <div id="sectionUpload" class="view-section active">
                <div class="card upload-card">
                    <div id="alertError" class="alert alert-error"></div>
                    <div class="download-box">
                        <div class="download-box-head">
                            <i data-lucide="external-link" style="width: 16px; height: 16px; color: var(--accent);"></i>
                            <span>Download Data Stok</span>
                        </div>
                        <button type="button" id="btnLoadApiData" class="btn-submit">
                            <i data-lucide="external-link" style="width: 18px; height: 18px;"></i> Buka Halaman Download
                        </button>
                        <span class="wifi-note">
                            <i data-lucide="wifi" style="width: 14px; height: 14px;"></i>
                            Pastikan tersambung ke WiFi / jaringan komputer kasir.
                        </span>
                    </div>
                    <div class="upload-divider"><span>lalu unggah file .json</span></div>
                    <div class="dropzone" id="dropzone">
                        <input type="file" id="json_file" accept=".json" aria-label="Upload file data stok JSON">
                        <i data-lucide="file-up" style="width: 28px; height: 28px;"></i>
                        <span class="dropzone-title" id="dropzoneTitle">Ketuk untuk pilih file</span>
                        <span class="dropzone-sub">Format .json</span>
                    </div>
                </div>
            </div>

            <div id="sectionModis" class="view-section">
                <div id="alertSuccessUpload" class="alert alert-success">File JSON berhasil diproses. Silakan input PLU Stock Opname.</div>
                <div id="cacheInfo" class="cache-info">
                    <span id="cacheBadge" class="cache-badge">Status Cache</span>
                    <div id="cacheDetails">Data tersimpan di cache. Silakan input PLU Stock Opname.</div>
                </div>
                <div class="card">
                    <div class="form-box">
                        <label for="txtInputPluSO">Input PLU Stock Opname (pisah enter, spasi, atau koma):</label>
                        <textarea id="txtInputPluSO" class="textarea-plu" placeholder="20024079&#10;10036631&#10;20011223"></textarea>
                        <button type="button" id="btnProsesPluSO" class="btn-submit">
                            <i data-lucide="play" style="width: 16px; height: 16px;"></i> Proses
                        </button>
                        <div id="pluSummaryBox" class="plu-summary-box"></div>
                    </div>
                </div>
            </div>

            <div id="sectionLaporan" class="view-section">
                <div class="card card-laporan">
                    <div id="modisButtonsPanel" class="modis-buttons-panel">
                        <div class="modis-buttons-head">Pilih Modis yang ingin di SO:</div>
                        <div id="modisButtonsList" class="modis-buttons-list"></div>
                    </div>

                    <div id="activeModisBar" class="active-modis-bar">
                        <span id="activeModisTitle" class="active-modis-title">Modis: -</span>
                        <button type="button" id="btnGantiModis" class="btn-ganti-modis">Ganti Modis</button>
                    </div>

                    <div class="laporan-header-actions" id="laporanSubActions" style="display: none;">
                        <button type="button" id="btnItemBelumInput" class="btn-laporan-action">
                            <i data-lucide="alert-circle" style="width: 14px; height: 14px;"></i> Item Belum Input Atau ITT
                        </button>
                    </div>

                    <div class="table-responsive" id="laporanTableWrapper" style="display: none;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Modis</th>
                                    <th>PLU</th>
                                    <th>Deskripsi</th>
                                    <th>LPPTK</th>
                                    <th>Qty Fisik</th>
                                    <th>Selisih</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody"></tbody>
                        </table>
                    </div>

                    <div class="search-box-container" id="laporanSearchContainer" style="display: none;">
                        <button type="button" id="btnRefreshSearch" class="btn-refresh-search" title="Reset & Fokus Pencarian">
                            <i data-lucide="rotate-ccw" style="width: 18px; height: 18px;"></i>
                        </button>
                        <div class="search-input-wrapper">
                            <i data-lucide="search" class="search-icon-inside"></i>
                            <input type="text" id="searchInput" class="search-input" inputmode="numeric" pattern="[0-9]*" placeholder="Ketik PLU / 5 digit akhir Barcode ...">
                        </div>
                        <button type="button" id="btnStartScan" class="btn-scan-camera" title="Scan Barcode Kamera">
                            <i data-lucide="camera" style="width: 18px; height: 18px;"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div id="sectionHasilAkhir" class="view-section">
                <div class="card card-laporan">
                    <div class="action-bar-hasil">
                        <button type="button" id="btnUploadDB" class="btn-upload-db">
                            <i data-lucide="database" style="width: 14px; height: 14px;"></i> Upload
                        </button>
                        <button type="button" id="btnSalinHasilAkhir" class="btn-copy-data">
                            <i data-lucide="copy" style="width: 14px; height: 14px;"></i> Salin
                        </button>
                        <button type="button" id="btnResetHasilAkhir" class="btn-reset-data">
                            <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i> Reset
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr id="tableHasilAkhirHeader">
                                    <th>Modis</th>
                                    <th>PLU</th>
                                    <th>Deskripsi</th>
                                    <th>Harga</th>
                                    <th>Selisih</th>
                                    <th>Total Harga</th>
                                </tr>
                            </thead>
                            <tbody id="tableHasilAkhirBody">
                                <tr>
                                    <td colspan="6" style="text-align: left; color: var(--text-sub); padding: 16px;">Pilih Modis di Daftar Item Stock Opname terlebih dahulu.</td>
                                </tr>
                            </tbody>
                            <tfoot id="tableHasilAkhirFoot" style="display: none;">
                                <tr>
                                    <td colspan="5" style="text-align: right; font-weight: 600;">Selisih Total Harga</td>
                                    <td id="cellTotalHargaFooter" style="text-align: right; font-weight: 600;">0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <footer class="bottom-footer">
        <div class="footer-menu-wrapper">
            <label for="footerMenuDropdown" class="footer-menu-label">
                <i data-lucide="menu" style="width: 16px; height: 16px; color: var(--accent);"></i>
                <span>Pilih Menu:</span>
            </label>
            <select id="footerMenuDropdown" class="footer-menu-select">
                <option value="sectionUpload">Download & Upload Data</option>
                <option value="sectionModis">Input PLU Stock Opname</option>
                <option value="sectionLaporan" data-requires-filter="true">Daftar Item Stock Opname</option>
                <option value="sectionHasilAkhir" data-requires-filter="true">Hasil Selisih Stock Opname</option>
            </select>
        </div>
    </footer>

    <div id="inputModal" class="modal-overlay">
        <div class="modal-card">
            <div class="modal-img-container">
                <img id="modalProductImg" src="" alt="Gambar Produk" referrerpolicy="no-referrer" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%236f6d63\' stroke-width=\'1.5\'><rect x=\'3\' y=\'3\' width=\'18\' height=\'18\' rx=\'2\'/><circle cx=\'8.5\' cy=\'8.5\' r=\'1.5\'/><polyline points=\'21 15 16 10 5 21\'/></svg>'">
            </div>
            <div class="modal-header">
                <div id="modalPlumd" class="modal-item-title">PLUMD</div>
                <div id="modalDesc" class="modal-item-desc">Deskripsi Item</div>
            </div>
            <div class="modal-body">
                <label for="modalInputValue">Jumlah Input:</label>
                <input type="text" id="modalInputValue" class="modal-input" readonly inputmode="none" placeholder="0">
                <div class="modal-action-btns">
                    <button type="button" id="btnModalMinus" class="btn-action-modal btn-minus"><i data-lucide="minus" style="width: 16px; height: 16px;"></i> Kurang</button>
                    <button type="button" id="btnModalPlus" class="btn-action-modal btn-plus"><i data-lucide="plus" style="width: 16px; height: 16px;"></i> Tambah</button>
                </div>
                <div class="numpad-container">
                    <button type="button" class="btn-num" data-num="1">1</button>
                    <button type="button" class="btn-num" data-num="2">2</button>
                    <button type="button" class="btn-num" data-num="3">3</button>
                    <button type="button" class="btn-num" data-num="4">4</button>
                    <button type="button" class="btn-num" data-num="5">5</button>
                    <button type="button" class="btn-num" data-num="6">6</button>
                    <button type="button" class="btn-num" data-num="7">7</button>
                    <button type="button" class="btn-num" data-num="8">8</button>
                    <button type="button" class="btn-num" data-num="9">9</button>
                    <button type="button" class="btn-num btn-num-clear" id="btnNumClear">C</button>
                    <button type="button" class="btn-num" data-num="0">0</button>
                    <button type="button" class="btn-num btn-num-del" id="btnNumDel"><i data-lucide="delete" style="width: 18px; height: 18px;"></i></button>
                </div>
                <button type="button" id="btnModalClose" class="btn-close-modal">Close</button>
            </div>
        </div>
    </div>

    <div id="scanModal" class="modal-overlay">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-item-title">Scan Barcode</div>
                <div class="modal-item-desc">Arahkan kamera ke barcode produk</div>
            </div>
            <div class="modal-body">
                <div id="scannerContainer"></div>
                <button type="button" id="btnCloseScanModal" class="btn-close-modal">Tutup Kamera</button>
            </div>
        </div>
    </div>

    <div id="toastNotification" class="toast-notification"><span id="toastMessage">Notifikasi</span></div>
    <div id="loadingOverlay" class="loading-overlay"><div class="spinner"></div><div id="loadingText">Memproses data...</div></div>

    <script>
        const ACTIVE_STORE_CODE = <?= json_encode($kode_toko) ?>;
        const selectedAccount = 'SSL';
        const DATA_SO_URL = 'http://192.168.137.1:3000/data_stok.html';

        const footerMenuDropdown = document.getElementById('footerMenuDropdown');
        const sectionMap = {
            sectionUpload: document.getElementById('sectionUpload'),
            sectionModis: document.getElementById('sectionModis'),
            sectionLaporan: document.getElementById('sectionLaporan'),
            sectionHasilAkhir: document.getElementById('sectionHasilAkhir')
        };

        const btnLoadApiData = document.getElementById('btnLoadApiData');
        const fileInput = document.getElementById('json_file');
        const txtInputPluSO = document.getElementById('txtInputPluSO');
        const btnProsesPluSO = document.getElementById('btnProsesPluSO');
        const pluSummaryBox = document.getElementById('pluSummaryBox');

        const modisButtonsPanel = document.getElementById('modisButtonsPanel');
        const modisButtonsList = document.getElementById('modisButtonsList');
        const activeModisBar = document.getElementById('activeModisBar');
        const activeModisTitle = document.getElementById('activeModisTitle');
        const btnGantiModis = document.getElementById('btnGantiModis');
        const laporanSubActions = document.getElementById('laporanSubActions');
        const laporanTableWrapper = document.getElementById('laporanTableWrapper');
        const laporanSearchContainer = document.getElementById('laporanSearchContainer');

        const tableBody = document.getElementById('tableBody');
        const tableHasilAkhirBody = document.getElementById('tableHasilAkhirBody');
        const tableHasilAkhirFoot = document.getElementById('tableHasilAkhirFoot');
        const cellTotalHargaFooter = document.getElementById('cellTotalHargaFooter');

        const alertError = document.getElementById('alertError');
        const alertSuccessUpload = document.getElementById('alertSuccessUpload');
        const cacheInfo = document.getElementById('cacheInfo');
        const cacheBadge = document.getElementById('cacheBadge');
        const cacheDetails = document.getElementById('cacheDetails');

        const searchInput = document.getElementById('searchInput');
        const btnStartScan = document.getElementById('btnStartScan');
        const btnRefreshSearch = document.getElementById('btnRefreshSearch');
        const btnSalinHasilAkhir = document.getElementById('btnSalinHasilAkhir');
        const btnUploadDB = document.getElementById('btnUploadDB');
        const btnResetHasilAkhir = document.getElementById('btnResetHasilAkhir');
        const btnItemBelumInput = document.getElementById('btnItemBelumInput');

        const inputModal = document.getElementById('inputModal');
        const modalProductImg = document.getElementById('modalProductImg');
        const modalPlumd = document.getElementById('modalPlumd');
        const modalDesc = document.getElementById('modalDesc');
        const modalInputValue = document.getElementById('modalInputValue');
        const btnModalMinus = document.getElementById('btnModalMinus');
        const btnModalPlus = document.getElementById('btnModalPlus');
        const btnModalClose = document.getElementById('btnModalClose');
        const numBtns = document.querySelectorAll('.btn-num[data-num]');
        const btnNumClear = document.getElementById('btnNumClear');
        const btnNumDel = document.getElementById('btnNumDel');

        const scanModal = document.getElementById('scanModal');
        const btnCloseScanModal = document.getElementById('btnCloseScanModal');
        const toastNotification = document.getElementById('toastNotification');
        const toastMessage = document.getElementById('toastMessage');
        const loadingOverlay = document.getElementById('loadingOverlay');
        const loadingText = document.getElementById('loadingText');

        let globalProcessedItems = [];
        let globalByPluMap = new Map();
        let currentFilteredItems = [];
        let selectedModisKey = null;
        let plumdToBarcodesMap = new Map();
        let activeItemKey = null;
        let lastUpdatedPlumdKey = null;
        let html5QrCode = null;
        let toastTimeout = null;
        let currentActiveSectionId = 'sectionUpload';

        numBtns.forEach(btn => btn.addEventListener('click', () => {
            const val = btn.getAttribute('data-num');
            modalInputValue.value = (modalInputValue.value === '0' || modalInputValue.value === '') ? val : modalInputValue.value + val;
        }));
        btnNumClear.addEventListener('click', () => { modalInputValue.value = ''; });
        btnNumDel.addEventListener('click', () => { modalInputValue.value = modalInputValue.value.slice(0, -1); });

        function showToast(message, type = 'success') {
            if (toastTimeout) clearTimeout(toastTimeout);
            toastMessage.innerText = message;
            toastNotification.className = `toast-notification show ${type === 'error' ? 'toast-error' : 'toast-success'}`;
            toastTimeout = setTimeout(() => { toastNotification.classList.remove('show'); }, 3000);
        }
        function showLoading(text = 'Memproses data...') { loadingText.innerText = text; loadingOverlay.classList.add('active'); }
        function hideLoading() { loadingOverlay.classList.remove('active'); }

        function getPluCacheKey() { return `so_plu_list_${ACTIVE_STORE_CODE}_${selectedAccount}`; }
        function getSelectedModisCacheKey() { return `so_selected_modis_${ACTIVE_STORE_CODE}_${selectedAccount}`; }

        function getSavedPluList() {
            try {
                const arr = JSON.parse(localStorage.getItem(getPluCacheKey()) || '[]');
                return Array.isArray(arr) ? arr.map(p => String(p).trim()).filter(Boolean) : [];
            } catch (e) { return []; }
        }
        function savePluList(pluArray) {
            localStorage.setItem(getPluCacheKey(), JSON.stringify(pluArray));
            updateMenuLockStatus();
        }
        function getSavedModis() {
            const val = localStorage.getItem(getSelectedModisCacheKey());
            return val ? String(val).trim() : null;
        }
        function saveSelectedModis(modisKey) {
            if (modisKey) {
                localStorage.setItem(getSelectedModisCacheKey(), String(modisKey));
            } else {
                localStorage.removeItem(getSelectedModisCacheKey());
            }
        }

        function updateMenuLockStatus() {
            const hasPlu = getSavedPluList().length > 0;
            footerMenuDropdown.querySelectorAll('option[data-requires-filter="true"]').forEach(opt => { opt.disabled = !hasPlu; });
            return hasPlu;
        }

        function initDB() {
            return new Promise((resolve, reject) => {
                const req = indexedDB.open('StockOpnameDB', 2);
                req.onupgradeneeded = (e) => {
                    if (!e.target.result.objectStoreNames.contains('data_store')) e.target.result.createObjectStore('data_store');
                };
                req.onsuccess = () => resolve(req.result);
                req.onerror = () => reject('Gagal membuka IndexedDB');
            });
        }
        function getJsonCacheKey() { return `cached_json_${ACTIVE_STORE_CODE}`; }
        function getInputCacheKey() { return `cached_input_state_${ACTIVE_STORE_CODE}_${selectedAccount}`; }

        async function saveToCache(data) {
            const db = await initDB();
            db.transaction('data_store', 'readwrite').objectStore('data_store').put({ data, timestamp: new Date().toISOString() }, getJsonCacheKey());
        }
        async function saveInputStateToCache() {
            const db = await initDB();
            const inputState = {
                itemsInputData: globalProcessedItems.map(item => ({ key: String(item.PLUMD || '').trim(), stokFisik: item.STOK_FISIK, history: item.INPUT_HISTORY || [] })),
                lastUpdatedKey: lastUpdatedPlumdKey
            };
            db.transaction('data_store', 'readwrite').objectStore('data_store').put(inputState, getInputCacheKey());
        }
        async function loadInputStateFromCache() {
            const db = await initDB();
            const req = db.transaction('data_store', 'readonly').objectStore('data_store').get(getInputCacheKey());
            return new Promise((resolve) => {
                req.onsuccess = () => {
                    if (req.result) {
                        lastUpdatedPlumdKey = req.result.lastUpdatedKey || null;
                        const map = new Map((req.result.itemsInputData || []).map(d => [String(d.key), d]));
                        globalProcessedItems.forEach(item => {
                            const saved = map.get(String(item.PLUMD || '').trim());
                            if (saved) { item.STOK_FISIK = saved.stokFisik; item.INPUT_HISTORY = saved.history || []; }
                        });
                    }
                    resolve(true);
                };
                req.onerror = () => resolve(false);
            });
        }

        function formatDateTime(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            return isNaN(d.getTime()) ? '' : `${d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })} pukul ${d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`;
        }
        function displayCacheStatusInfo(isNew, timeIso) {
            cacheInfo.style.display = 'block';
            cacheBadge.className = `cache-badge ${isNew ? 'cache-badge-new' : 'cache-badge-old'}`;
            cacheBadge.innerText = isNew ? 'Data Stok Baru' : 'Data Stok Lama';
            cacheDetails.innerHTML = `Cache stok (${formatDateTime(timeIso)}). Silakan input PLU Stock Opname.`;
        }

        function scrollToLastUpdatedItem() {
            if (!lastUpdatedPlumdKey || !selectedModisKey) return;
            const targetId = `rowItem_${escapeHtml(lastUpdatedPlumdKey)}`;

            requestAnimationFrame(() => {
                setTimeout(() => {
                    const targetRow = document.getElementById(targetId);
                    if (!targetRow || !laporanTableWrapper) return;

                    const wrapperRect = laporanTableWrapper.getBoundingClientRect();
                    const rowRect = targetRow.getBoundingClientRect();
                    const offsetInsideWrapper = rowRect.top - wrapperRect.top + laporanTableWrapper.scrollTop;
                    const centeredTop = offsetInsideWrapper - (laporanTableWrapper.clientHeight / 2) + (rowRect.height / 2);

                    laporanTableWrapper.scrollTo({
                        top: Math.max(0, centeredTop),
                        behavior: 'smooth'
                    });
                }, 120);
            });
        }

        async function loadFromCache() {
            try {
                const db = await initDB();
                const req = db.transaction('data_store', 'readonly').objectStore('data_store').get(getJsonCacheKey());
                req.onsuccess = async () => {
                    if (req.result) {
                        processData(req.result.data || req.result);
                        await loadInputStateFromCache();
                        displayCacheStatusInfo(false, req.result.timestamp || null);
                        const savedPlus = getSavedPluList();
                        if (savedPlus.length > 0) {
                            txtInputPluSO.value = savedPlus.join('\n');
                            applyPluFilterAndRender(savedPlus, false, true);
                            switchToSection('sectionLaporan');
                            scrollToLastUpdatedItem();
                        } else {
                            switchToSection('sectionModis');
                        }
                    } else {
                        switchToSection('sectionUpload');
                    }
                };
            } catch (e) { switchToSection('sectionUpload'); }
        }

        function switchToSection(sectionId) {
            const target = sectionMap[sectionId];
            if (!target) return;
            const opt = footerMenuDropdown.querySelector(`option[value="${sectionId}"]`);
            if (opt && opt.disabled) {
                showToast('Input PLU Stock Opname terlebih dahulu.', 'error');
                footerMenuDropdown.value = currentActiveSectionId;
                return;
            }
            Object.values(sectionMap).forEach(sec => sec.classList.remove('active'));
            currentActiveSectionId = sectionId;
            footerMenuDropdown.value = sectionId;
            target.classList.add('active');

            if (sectionId === 'sectionLaporan') {
                renderModisSelectionView();
                scrollToLastUpdatedItem();
            } else if (sectionId === 'sectionHasilAkhir') {
                renderTableHasilAkhir();
            }
            if (window.lucide) lucide.createIcons();
        }
        footerMenuDropdown.addEventListener('change', function() { switchToSection(this.value); });

        window.addEventListener('DOMContentLoaded', () => {
            updateMenuLockStatus();
            loadFromCache();
            if (window.lucide) lucide.createIcons();
        });

        btnLoadApiData.addEventListener('click', () => {
            alertError.style.display = 'none';
            if (!window.open(DATA_SO_URL, '_blank', 'noopener,noreferrer')) {
                alertError.innerText = 'Popup diblokir browser: ' + DATA_SO_URL;
                alertError.style.display = 'block';
            }
        });

        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            alertError.style.display = 'none';
            if (!file) return;
            document.getElementById('dropzoneTitle').innerText = file.name;
            const reader = new FileReader();
            reader.onload = async (e) => {
                try {
                    const data = JSON.parse(e.target.result);
                    if (!data || !Array.isArray(data.data)) throw new Error('Struktur JSON tidak valid.');
                    const nowIso = new Date().toISOString();
                    await saveToCache(data);
                    processData(data);
                    await loadInputStateFromCache();
                    displayCacheStatusInfo(true, nowIso);
                    const savedPlus = getSavedPluList();
                    if (savedPlus.length > 0) {
                        txtInputPluSO.value = savedPlus.join('\n');
                        applyPluFilterAndRender(savedPlus, false, true);
                        switchToSection('sectionLaporan');
                        scrollToLastUpdatedItem();
                    } else {
                        switchToSection('sectionModis');
                    }
                    showToast('File JSON berhasil dimuat!', 'success');
                } catch (err) {
                    alertError.innerText = err.message || 'Gagal membaca JSON.';
                    alertError.style.display = 'block';
                }
            };
            reader.readAsText(file);
        });

        function processData(data) {
            if (!data || !Array.isArray(data.data)) return;
            plumdToBarcodesMap.clear();
            globalByPluMap.clear();
            for (const item of data.data) {
                const plumd = String(item.PLUMD || '').trim();
                const barcd = String(item.BARCD || '').trim();
                if (!plumd) continue;
                if (barcd) {
                    if (!plumdToBarcodesMap.has(plumd)) plumdToBarcodesMap.set(plumd, new Set());
                    plumdToBarcodesMap.get(plumd).add(barcd);
                }
                if (!globalByPluMap.has(plumd)) {
                    const rakFull = String(item.NAMA_RAK || '').trim();
                    item.NAMA_RAK_FULL = rakFull;
                    item.NAMA_RAK_SHORT = rakFull.substring(0, 6).trim() || 'TANPA';
                    item.STOK_FISIK = undefined;
                    item.INPUT_HISTORY = [];
                    globalByPluMap.set(plumd, item);
                }
            }
            globalProcessedItems = Array.from(globalByPluMap.values());
            updateMenuLockStatus();
        }

        function parsePluInput(rawText) {
            const tokens = String(rawText || '').split(/[\s,;|\n\r\t]+/).map(t => t.replace(/[^0-9]/g, '').trim()).filter(Boolean);
            return Array.from(new Set(tokens));
        }

        function applyPluFilterAndRender(pluList, showSummary = true, restoreCachedModis = false) {
            const uniquePlus = Array.from(new Set(pluList.map(p => String(p).trim()).filter(Boolean)));
            const matched = [];
            const notFound = [];
            uniquePlus.forEach(plu => globalByPluMap.has(plu) ? matched.push(globalByPluMap.get(plu)) : notFound.push(plu));

            currentFilteredItems = matched;

            const availableModis = new Set(matched.map(i => i.NAMA_RAK_SHORT || 'TANPA'));
            const cachedModis = restoreCachedModis ? getSavedModis() : null;
            if (cachedModis && availableModis.has(cachedModis)) {
                selectedModisKey = cachedModis;
            } else {
                selectedModisKey = null;
                saveSelectedModis(null);
            }

            if (showSummary) {
                pluSummaryBox.style.display = 'block';
                pluSummaryBox.innerHTML = `<strong>${matched.length}</strong> PLU unik ditemukan di <strong>${availableModis.size}</strong> Modis` +
                    (notFound.length ? `<br><span style="color:#d9534f;">PLU tidak ditemukan: ${escapeHtml(notFound.join(', '))}</span>` : '');
            }
            renderModisSelectionView();
        }

        btnProsesPluSO.addEventListener('click', () => {
            if (globalByPluMap.size === 0) return showToast('Data stok belum dimuat.', 'error');
            const parsedPlus = parsePluInput(txtInputPluSO.value);
            if (!parsedPlus.length) return showToast('Masukkan minimal 1 PLU yang valid.', 'error');
            savePluList(parsedPlus);
            applyPluFilterAndRender(parsedPlus, true, false);
            switchToSection('sectionLaporan');
            showToast(`Memproses ${parsedPlus.length} PLU unik.`, 'success');
        });

        function getModisGroupsFromFiltered() {
            const groups = new Map();
            currentFilteredItems.forEach(item => {
                const key = item.NAMA_RAK_SHORT || 'TANPA';
                if (!groups.has(key)) groups.set(key, []);
                groups.get(key).push(item);
            });
            return new Map([...groups.entries()].sort((a, b) => a[0].localeCompare(b[0])));
        }

        function renderModisSelectionView() {
            const groups = getModisGroupsFromFiltered();
            modisButtonsList.innerHTML = '';

            if (groups.size === 0) {
                modisButtonsPanel.style.display = 'block';
                activeModisBar.style.display = 'none';
                laporanSubActions.style.display = 'none';
                laporanTableWrapper.style.display = 'none';
                laporanSearchContainer.style.display = 'none';
                modisButtonsList.innerHTML = `<span style="font-size:12px; color:var(--text-sub);">Tidak ada Modis dari PLU yang diinput.</span>`;
                return;
            }

            if (!selectedModisKey) {
                modisButtonsPanel.style.display = 'block';
                activeModisBar.style.display = 'none';
                laporanSubActions.style.display = 'none';
                laporanTableWrapper.style.display = 'none';
                laporanSearchContainer.style.display = 'none';

                groups.forEach((items, modisKey) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn-modis-pick';
                    btn.textContent = `${modisKey} (${items.length})`;
                    btn.addEventListener('click', () => {
                        selectedModisKey = modisKey;
                        saveSelectedModis(modisKey);
                        renderModisSelectionView();
                        searchInput.value = '';
                        renderTable(getItemsForSelectedModis());
                        scrollToLastUpdatedItem();
                    });
                    modisButtonsList.appendChild(btn);
                });
            } else {
                modisButtonsPanel.style.display = 'none';
                activeModisBar.style.display = 'flex';
                activeModisTitle.textContent = `Modis Terpilih: ${selectedModisKey}`;
                laporanSubActions.style.display = 'flex';
                laporanTableWrapper.style.display = 'flex';
                laporanSearchContainer.style.display = 'flex';
                renderTable(getItemsForSelectedModis());
            }
        }

        btnGantiModis.addEventListener('click', () => {
            selectedModisKey = null;
            saveSelectedModis(null);
            renderModisSelectionView();
        });

        function getItemsForSelectedModis() {
            if (!selectedModisKey) return [];
            return currentFilteredItems.filter(item => (item.NAMA_RAK_SHORT || 'TANPA') === selectedModisKey);
        }

        function performSearch(query) {
            query = query.trim();
            const baseItems = getItemsForSelectedModis();
            if (!query) return renderTable(baseItems);
            const searched = baseItems.filter(item => {
                const plumd = String(item.PLUMD || '');
                if (plumd.includes(query)) return true;
                const barcodes = plumdToBarcodesMap.get(plumd);
                if (barcodes) for (const b of barcodes) if (b.includes(query)) return true;
                return false;
            });
            renderTable(searched);
            if (searched.length === 1) openInputModalByKey(String(searched[0].PLUMD || '').trim());
        }

        searchInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            performSearch(this.value);
        });
        btnRefreshSearch.addEventListener('click', () => { searchInput.value = ''; renderTable(getItemsForSelectedModis()); searchInput.focus(); });

        btnItemBelumInput.addEventListener('click', () => {
            const belum = getItemsForSelectedModis().filter(item => ((parseInt(item.QTY) || 0) + (parseInt(item.NPB) || 0)) !== 0 && item.STOK_FISIK === undefined);
            renderTable(belum);
            showToast(`Menampilkan ${belum.length} item belum diinput.`, 'success');
        });

        function renderTable(items) {
            if (!items || !items.length) {
                tableBody.innerHTML = `<tr><td colspan="6" style="text-align:left; color:var(--text-sub); padding:16px;">Data tidak ditemukan.</td></tr>`;
                return;
            }
            let rowsHtml = '';
            for (const item of items) {
                const stokLpp = (parseInt(item.QTY) || 0) + (parseInt(item.NPB) || 0);
                const modis = `${item.NAMA_RAK_SHORT}-${item.NOSHELF || ''}-${item.KIRIKANAN || ''}`;
                const pluKey = String(item.PLUMD || '').trim();
                const highlightClass = pluKey === lastUpdatedPlumdKey ? 'last-updated-row' : '';
                const valFisik = item.STOK_FISIK !== undefined ? item.STOK_FISIK : '';
                const diff = (item.STOK_FISIK !== undefined ? item.STOK_FISIK : 0) - stokLpp;
                const selStr = diff > 0 ? `+${diff}` : `${diff}`;
                const selCls = diff > 0 ? 'badge-selisih-positif' : (diff < 0 ? 'badge-selisih-negatif' : '');
                const historyStr = (item.INPUT_HISTORY || []).join('');

                rowsHtml += `
                    <tr id="rowItem_${escapeHtml(pluKey)}" class="${highlightClass}">
                        <td>${escapeHtml(modis)}</td>
                        <td>${escapeHtml(pluKey)}</td>
                        <td>${escapeHtml(item.DESC2 || '')}</td>
                        <td class="badge-stok">${stokLpp}</td>
                        <td class="badge-stok-fisik badge-stok-fisik-clickable" onclick="openInputModalByKey('${escapeHtml(pluKey)}')"><span>${valFisik}</span></td>
                        <td class="badge-selisih ${selCls}">${selStr}</td>
                    </tr>
                    <tr class="history-row ${highlightClass}">
                        <td colspan="6" class="td-history">History Input: ${escapeHtml(historyStr)}</td>
                    </tr>
                `;
            }
            tableBody.innerHTML = rowsHtml;
        }

        function renderTableHasilAkhir() {
            if (!selectedModisKey) {
                tableHasilAkhirBody.innerHTML = `<tr><td colspan="6" style="text-align:left; color:var(--text-sub); padding:16px;">Silakan pilih Modis di Daftar Item Stock Opname terlebih dahulu.</td></tr>`;
                tableHasilAkhirFoot.style.display = 'none';
                return;
            }

            const modisItems = getItemsForSelectedModis();
            let rowsHtml = '';
            let grandTotalHarga = 0;

            for (const item of modisItems) {
                const stokLpp = (parseInt(item.QTY) || 0) + (parseInt(item.NPB) || 0);
                const modis = `${item.NAMA_RAK_SHORT}-${item.NOSHELF || ''}-${item.KIRIKANAN || ''}`;
                const selisih = item.STOK_FISIK === undefined ? -stokLpp : (item.STOK_FISIK - stokLpp);
                if (selisih !== 0) {
                    const harga = parseFloat(item.PRICE || 0);
                    const totalHarga = harga * selisih;
                    grandTotalHarga += totalHarga;
                    const cls = selisih > 0 ? 'badge-selisih-positif' : 'badge-selisih-negatif';
                    rowsHtml += `
                        <tr>
                            <td>${escapeHtml(modis)}</td>
                            <td>${escapeHtml(item.PLUMD || '')}</td>
                            <td>${escapeHtml(item.DESC2 || '')}</td>
                            <td style="text-align:right;">${harga.toLocaleString('id-ID')}</td>
                            <td class="badge-selisih ${cls}">${selisih > 0 ? '+' + selisih : selisih}</td>
                            <td style="text-align:right;" class="badge-selisih ${cls}">${totalHarga > 0 ? '+' + totalHarga.toLocaleString('id-ID') : totalHarga.toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                }
            }

            if (!rowsHtml) {
                tableHasilAkhirBody.innerHTML = `<tr><td colspan="6" style="text-align:left; color:var(--text-sub); padding:16px;">Tidak ada data selisih untuk Modis ${escapeHtml(selectedModisKey)}.</td></tr>`;
                tableHasilAkhirFoot.style.display = 'none';
            } else {
                tableHasilAkhirBody.innerHTML = rowsHtml;
                tableHasilAkhirFoot.style.display = 'table-footer-group';
                cellTotalHargaFooter.className = grandTotalHarga > 0 ? 'badge-selisih-positif' : (grandTotalHarga < 0 ? 'badge-selisih-negatif' : '');
                cellTotalHargaFooter.innerText = grandTotalHarga > 0 ? `+${grandTotalHarga.toLocaleString('id-ID')}` : grandTotalHarga.toLocaleString('id-ID');
            }
        }

        async function uploadKeDatabase() {
            const modisItems = getItemsForSelectedModis();
            if (!modisItems.length) return showToast('Pilih Modis terlebih dahulu.', 'error');
            if (!confirm(`Upload data Modis ${selectedModisKey} ke MySQL untuk toko ${ACTIVE_STORE_CODE}?`)) return;

            const payloadItems = modisItems.map(item => {
                const stokLpp = (parseInt(item.QTY) || 0) + (parseInt(item.NPB) || 0);
                const stokFisik = item.STOK_FISIK !== undefined ? item.STOK_FISIK : 0;
                const selisih = stokFisik - stokLpp;
                const harga = parseFloat(item.PRICE || 0);
                return { nama_rak: item.NAMA_RAK_FULL || '', noshelf: item.NOSHELF || '', kirikanan: item.KIRIKANAN || '', plumd: item.PLUMD || '', deskripsi: item.DESC2 || '', harga, qty_lpp: stokLpp, stok_fisik: stokFisik, selisih, total_harga_selisih: harga * selisih };
            });

            showLoading('Mengunggah data...');
            try {
                const fd = new FormData();
                fd.append('action', 'upload_db');
                fd.append('account', selectedAccount);
                fd.append('items', JSON.stringify(payloadItems));
                const json = await (await fetch(window.location.href, { method: 'POST', body: fd })).json();
                showToast(json.message, json.success ? 'success' : 'error');
            } catch (e) { showToast('Gagal mengupload data.', 'error'); } finally { hideLoading(); }
        }
        btnUploadDB.addEventListener('click', uploadKeDatabase);

        function copyHasilAkhir() {
            const modisItems = getItemsForSelectedModis();
            if (!modisItems.length) return showToast('Pilih Modis terlebih dahulu.', 'error');
            const plus = [], minus = [];
            let total = 0;
            for (const item of modisItems) {
                const stokLpp = (parseInt(item.QTY) || 0) + (parseInt(item.NPB) || 0);
                const selisih = item.STOK_FISIK === undefined ? -stokLpp : (item.STOK_FISIK - stokLpp);
                if (selisih !== 0) {
                    total += parseFloat(item.PRICE || 0) * selisih;
                    const entry = { left: `${item.PLUMD} ${String(item.DESC2 || '').trim()}`, sel: selisih > 0 ? `(+${selisih})` : `(${selisih})` };
                    (selisih > 0 ? plus : minus).push(entry);
                }
            }
            if (!plus.length && !minus.length) return showToast('Tidak ada selisih untuk disalin.', 'error');
            const width = Math.max(35, ...[...plus, ...minus].map(x => x.left.length + 1 + x.sel.length));
            const pad = (l, r) => l + ' '.repeat(Math.max(1, width - l.length - r.length)) + r;
            let text = `\`\`\`\nHASIL SO ( ${selectedModisKey} )\n------------------------------\n`;
            if (plus.length) text += "-- ITEM PLUS --\n" + plus.map(x => pad(x.left, x.sel)).join('\n') + "\n\n";
            if (minus.length) text += "-- ITEM MINUS --\n" + minus.map(x => pad(x.left, x.sel)).join('\n') + "\n";
            text += `------------------------------\nTOTAL SELISIH : Rp ${total > 0 ? '+' + total.toLocaleString('id-ID') : total.toLocaleString('id-ID')}\n\`\`\``;
            navigator.clipboard?.writeText(text).then(() => showToast('Hasil SO disalin!', 'success'));
        }
        btnSalinHasilAkhir.addEventListener('click', copyHasilAkhir);

        async function resetAccountData() {
            if (!confirm('Reset daftar PLU, Modis terpilih, inputan stok fisik, dan history?')) return;
            localStorage.removeItem(getPluCacheKey());
            saveSelectedModis(null);
            txtInputPluSO.value = '';
            pluSummaryBox.style.display = 'none';
            currentFilteredItems = [];
            selectedModisKey = null;
            globalProcessedItems.forEach(item => { item.STOK_FISIK = undefined; item.INPUT_HISTORY = []; });
            lastUpdatedPlumdKey = null;
            await saveInputStateToCache();
            updateMenuLockStatus();
            switchToSection('sectionModis');
            showToast('Data berhasil direset.', 'success');
        }
        btnResetHasilAkhir.addEventListener('click', resetAccountData);

        function dismissKeyboard() {
            searchInput.blur();
            modalInputValue.blur();
            if (document.activeElement && typeof document.activeElement.blur === 'function') {
                document.activeElement.blur();
            }
        }

        function openInputModalByKey(pluKey) {
            dismissKeyboard();
            activeItemKey = pluKey;
            const item = globalByPluMap.get(String(pluKey));
            if (!item) return;
            modalProductImg.src = pluKey ? `https://cdn-klik.klikindomaret.com/klik-catalog/product/${pluKey}_1.jpg` : '';
            modalPlumd.innerText = item.PLUMD || '-';
            modalDesc.innerText = item.DESC2 || '-';
            modalInputValue.value = '';
            inputModal.classList.add('active');
            requestAnimationFrame(() => dismissKeyboard());
        }
        btnModalClose.addEventListener('click', () => { inputModal.classList.remove('active'); activeItemKey = null; });

        async function updateItemStock(op) {
            if (!activeItemKey) return;
            const item = globalByPluMap.get(String(activeItemKey));
            if (!item) return;
            const valInput = parseInt(modalInputValue.value) || 0;
            if (valInput <= 0) return showToast('Masukkan angka terlebih dahulu.', 'error');

            item.INPUT_HISTORY = item.INPUT_HISTORY || [];
            let currentFisik = item.STOK_FISIK !== undefined ? item.STOK_FISIK : 0;
            if (op === '+') {
                currentFisik += valInput;
                item.INPUT_HISTORY.push(item.INPUT_HISTORY.length === 0 ? `${valInput}` : `+${valInput}`);
            } else {
                currentFisik = Math.max(0, currentFisik - valInput);
                item.INPUT_HISTORY.push(`-${valInput}`);
            }
            item.STOK_FISIK = currentFisik;
            lastUpdatedPlumdKey = String(item.PLUMD || '').trim();
            await saveInputStateToCache();

            inputModal.classList.remove('active');
            activeItemKey = null;
            searchInput.value = '';
            renderTable(getItemsForSelectedModis());
            scrollToLastUpdatedItem();
        }
        btnModalPlus.addEventListener('click', () => updateItemStock('+'));
        btnModalMinus.addEventListener('click', () => updateItemStock('-'));

        btnStartScan.addEventListener('click', () => {
            if (typeof Html5Qrcode === 'undefined') return showToast('Scanner belum siap.', 'error');
            dismissKeyboard();
            scanModal.classList.add('active');
            if (!html5QrCode) html5QrCode = new Html5Qrcode('scannerContainer');
            html5QrCode.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 220, height: 180 } }, (decodedText) => {
                searchInput.value = decodedText.replace(/[^0-9]/g, '');
                stopScanner();
                performSearch(searchInput.value);
            }, () => {}).catch(() => showToast('Kamera tidak dapat diakses.', 'error'));
        });
        function stopScanner() {
            if (html5QrCode && html5QrCode.isScanning) html5QrCode.stop().then(() => scanModal.classList.remove('active')).catch(() => {});
            else scanModal.classList.remove('active');
        }
        btnCloseScanModal.addEventListener('click', stopScanner);

        function escapeHtml(text) {
            return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }
    </script>
</body>
</html>