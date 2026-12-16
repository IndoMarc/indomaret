<?php
require_once __DIR__ . '/auth_toko.php';
requireStoreLogin('Laporan Sales Paling Murah');

$kode_toko = $_SESSION['kode_toko'];
$nama_toko = $_SESSION['nama_toko'];

$message = '';
$deleteCode = $kode_toko; // Kode akses hapus mengikuti kode toko yang login
$days = ['Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Senin', 'Selasa', 'Rabu'];
$formData = [];

$clear_status = null; // 'success' | 'invalid_code' | 'error'
$clear_message = null;

$pdo = getDbConnection();

if (!$pdo) {
    $message = '<div class="alert alert-danger">Error: Koneksi database gagal.</div>';
} else {
    try {
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            if (strtoupper(trim($_POST['access_code'] ?? '')) === $deleteCode) {
                $pdo->beginTransaction();
                $stmtDelReports = $pdo->prepare("DELETE FROM sales_reports WHERE kode_toko = ?");
                $stmtDelReports->execute([$kode_toko]);

                $stmtDelItems = $pdo->prepare("DELETE FROM items WHERE kode_toko = ?");
                $stmtDelItems->execute([$kode_toko]);
                $pdo->commit();

                header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?deleted=1');
                exit;
            }
            $clear_status = 'invalid_code';
            $clear_message = 'Peringatan: Kode akses salah! Penghapusan data dibatalkan.';
            $message = "<div class='alert alert-danger'>Peringatan: Kode akses salah! Penghapusan data dibatalkan.</div>";
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['deleted'])) {
            $clear_status = 'success';
            $clear_message = "Peringatan: Seluruh data toko {$kode_toko} ({$nama_toko}) telah dihapus permanen dari database.";
            $message = "<div class='alert alert-success'>Seluruh data toko {$kode_toko} berhasil dihapus.</div>";
        }

        if (isset($_POST['action']) && $_POST['action'] === 'save') {
            $pdo->beginTransaction();

            $stmtDelReports = $pdo->prepare("DELETE FROM sales_reports WHERE kode_toko = ?");
            $stmtDelReports->execute([$kode_toko]);

            $stmtDelItems = $pdo->prepare("DELETE FROM items WHERE kode_toko = ?");
            $stmtDelItems->execute([$kode_toko]);

            $stmtItem  = $pdo->prepare("INSERT INTO items (kode_toko, slot_item, target_qty) VALUES (:kode_toko, :slot_item, :target_qty)");
            $stmtSales = $pdo->prepare("INSERT INTO sales_reports (kode_toko, item_id, day_name, shift_1, shift_2) VALUES (:kode_toko, :item_id, :day_name, :shift_1, :shift_2)");

            $insertedCount = 0;

            if (isset($_POST['items']) && is_array($_POST['items'])) {
                foreach ($_POST['items'] as $item) {
                    $slotItem = trim($item['slot_item'] ?? '');
                    if ($slotItem === '') {
                        continue;
                    }

                    $targetQty = (int)($item['target_qty'] ?? 0);

                    $stmtItem->execute([
                        ':kode_toko'  => $kode_toko,
                        ':slot_item'  => $slotItem,
                        ':target_qty' => $targetQty
                    ]);
                    $itemId = $pdo->lastInsertId();

                    foreach ($days as $day) {
                        $shift1 = (int)($item['sales'][$day]['shift_1'] ?? 0);
                        $shift2 = (int)($item['sales'][$day]['shift_2'] ?? 0);

                        $stmtSales->execute([
                            ':kode_toko' => $kode_toko,
                            ':item_id'   => $itemId,
                            ':day_name'  => $day,
                            ':shift_1'   => $shift1,
                            ':shift_2'   => $shift2,
                        ]);
                    }
                    $insertedCount++;
                }
            }

            if ($insertedCount > 0) {
                $pdo->commit();
                $message = "<div class='alert alert-success'>Berhasil menyimpan $insertedCount item ke database untuk toko {$kode_toko}!</div>";
            } else {
                $pdo->rollBack();
                $message = "<div class='alert alert-danger'>Tidak ada data yang diisi untuk disimpan.</div>";
            }
        }

        $stmtItems = $pdo->prepare("SELECT * FROM items WHERE kode_toko = ? ORDER BY id ASC");
        $stmtItems->execute([$kode_toko]);
        $existingItems = $stmtItems->fetchAll();

        $stmtGetSales = $pdo->prepare("SELECT * FROM sales_reports WHERE kode_toko = ? AND item_id = ?");

        foreach ($existingItems as $idx => $item) {
            $stmtGetSales->execute([$kode_toko, $item['id']]);
            $salesRows = $stmtGetSales->fetchAll();

            $salesByDay = [];
            foreach ($salesRows as $sr) {
                $salesByDay[$sr['day_name']] = [
                    'shift_1' => $sr['shift_1'],
                    'shift_2' => $sr['shift_2']
                ];
            }

            $formData[$idx] = [
                'slot_item'  => $item['slot_item'],
                'target_qty' => $item['target_qty'],
                'sales'      => $salesByDay
            ];
        }

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $clear_status = 'error';
        $clear_message = 'Gagal memproses data database: ' . $e->getMessage();
        $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

$initialRowCount = max(10, count($formData));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Laporan Sales Paling Murah - <?= htmlspecialchars($kode_toko . ' ' . $nama_toko) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&display=swap" rel="stylesheet">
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
            --danger: #d94e45;
            --danger-hover: #be3f37;
            --danger-soft: rgba(217, 78, 69, 0.12);
            --item-bg: #ffffff;
            --item-hover: #f5f4ee;
            --shadow: 0 1px 2px rgba(41, 38, 27, 0.04), 0 4px 16px rgba(41, 38, 27, 0.04);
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
                --danger: #e55c52;
                --danger-hover: #f06e64;
                --danger-soft: rgba(229, 92, 82, 0.16);
                --item-bg: #30302e;
                --item-hover: #3a3a37;
                --shadow: 0 1px 2px rgba(0, 0, 0, 0.2), 0 4px 16px rgba(0, 0, 0, 0.2);
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            padding: 6px 16px 16px;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            background-color: var(--card-bg);
            padding: 16px 20px 20px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            max-width: 1400px;
            margin: 0 auto;
        }

        .alert {
            padding: 8px 16px;
            border-radius: 10px;
            margin-bottom: 12px;
            text-align: center;
            font-weight: 500;
            font-size: 13px;
            border: 1px solid var(--border);
        }
        .alert-success { background-color: var(--accent-soft); color: var(--accent); border-color: var(--border-strong); }
        .alert-danger { background-color: var(--danger-soft); color: var(--danger); border-color: var(--danger); }

        .btn-sales-actions {
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            gap: 10px;
            align-items: center;
            justify-content: center;
            width: 100%;
            margin-top: 16px;
            margin-bottom: 16px;
            overflow-x: auto;
        }

        .btn-sales-actions > button {
            flex: 1 1 0;
            min-width: 110px;
            white-space: nowrap;
        }

        .btn-submit {
            background-color: var(--accent);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 11px 18px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .btn-submit:hover { background-color: var(--accent-hover); }
        .btn-submit:active { transform: scale(0.99); }
        .btn-submit:disabled { opacity: 0.7; cursor: wait; }

        .btn-clear-table {
            background-color: var(--item-bg);
            color: var(--danger);
            border: 1px solid var(--danger);
            border-radius: 10px;
            padding: 11px 18px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .btn-clear-table:hover {
            background-color: var(--danger-soft);
            color: var(--danger-hover);
        }
        .btn-clear-table:active { transform: scale(0.99); }

        .btn-add {
            background-color: var(--item-bg);
            color: var(--text-main);
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            padding: 11px 18px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
        }

        .btn-add:hover {
            background-color: var(--item-hover);
            border-color: var(--accent);
        }
        .btn-add:active { transform: scale(0.99); }

        .warning-banner-sales {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background-color: var(--danger-soft);
            border: 1px solid var(--danger);
            color: var(--text-main);
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 500;
        }

        .warning-banner-sales.show { display: flex; }

        .warning-banner-close {
            background: transparent;
            border: none;
            color: var(--danger);
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            line-height: 1;
            padding: 0 4px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 1px solid var(--border);
            border-radius: 12px;
            position: relative;
            background: var(--card-bg);
        }

        table { border-collapse: separate; border-spacing: 0; width: 100%; min-width: 1100px; font-size: 13px; }

        th, td {
            border-right: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            padding: 8px 6px;
            text-align: center;
            vertical-align: middle;
            background-color: var(--card-bg);
            color: var(--text-main);
        }

        th {
            background-color: var(--item-hover);
            color: var(--text-sub);
            font-weight: 600;
            font-size: 12px;
        }

        .sticky-col-1 { position: sticky; left: 0; z-index: 2; width: 115px; min-width: 115px; }
        .sticky-col-2 { position: sticky; left: 115px; z-index: 2; width: 70px; min-width: 70px; border-right: 2px solid var(--border-strong); }

        th.sticky-col-1, th.sticky-col-2 { background-color: var(--item-hover); z-index: 3; }
        td.sticky-col-1, td.sticky-col-2 { background-color: var(--card-bg); }

        .bg-day {
            background-color: var(--accent-soft);
            color: var(--accent);
            cursor: pointer;
            transition: opacity 0.2s;
            font-weight: 600;
        }
        .bg-day:hover { opacity: 0.85; }
        .bg-total { background-color: var(--item-hover); }
        .bg-summary { background-color: var(--item-hover); font-weight: 600; }

        input[type="text"], input[type="number"] {
            font-family: 'Inter', sans-serif;
            background-color: var(--card-bg);
            color: var(--text-main);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 6px 8px;
            font-size: 12px;
            outline: none;
            transition: all 0.15s ease-in-out;
        }

        input[type="text"]:focus, input[type="number"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 2px var(--accent-soft);
        }

        input[type="text"] { width: 100px; text-align: left; }
        input[type="number"] { width: 52px; text-align: center; -moz-appearance: textfield; }
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        input[readonly] {
            background-color: var(--item-hover);
            border-color: var(--border);
            font-weight: 600;
            color: var(--text-sub);
        }

        .modal-overlay-sales {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(41, 38, 27, 0.45);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-overlay-sales.active { display: flex; }

        .modal-card-sales {
            background: var(--card-bg);
            border-radius: 20px;
            width: 100%;
            max-width: 400px;
            padding: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid var(--border);
            transform: scale(0.95);
            transition: transform 0.2s ease;
            position: relative;
        }

        .modal-overlay-sales.active .modal-card-sales { transform: scale(1); }

        .btn-modal-close-x-sales {
            position: absolute;
            top: 16px;
            right: 16px;
            background: transparent;
            border: none;
            color: var(--text-sub);
            font-size: 20px;
            font-weight: 600;
            cursor: pointer;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.15s ease;
        }

        .btn-modal-close-x-sales:hover {
            background-color: var(--item-hover);
            color: var(--text-main);
        }

        .confirm-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 19px;
            font-weight: 600;
            color: var(--danger);
            margin-bottom: 8px;
            padding-right: 28px;
        }

        .confirm-desc {
            font-size: 14px;
            line-height: 1.5;
            color: var(--text-sub);
            margin-bottom: 14px;
        }

        .access-code-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 18px;
            width: 100%;
        }

        .access-code-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
        }

        .modal-card-sales .access-code-input {
            display: block;
            width: 100%;
            min-width: 100%;
            height: 46px;
            padding: 10px 14px;
            font-size: 16px;
            font-family: inherit;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-weight: 600;
            text-align: center;
            background-color: var(--item-bg);
            color: var(--text-main);
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .modal-card-sales .access-code-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .access-code-error {
            display: none;
            font-size: 12px;
            font-weight: 500;
            color: var(--danger);
            margin-top: 2px;
        }

        .access-code-error.show { display: block; }

        .confirm-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn-confirm-cancel {
            background-color: var(--item-bg);
            color: var(--text-main);
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }

        .btn-confirm-cancel:hover { background-color: var(--item-hover); }

        .btn-confirm-danger {
            background-color: var(--danger);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
        }

        .btn-confirm-danger:hover { background-color: var(--danger-hover); }
        .btn-confirm-danger:disabled { opacity: 0.7; cursor: wait; }

        .toast-copy {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--text-main);
            color: var(--bg-color);
            padding: 10px 20px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            z-index: 10002;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            max-width: calc(100% - 32px);
            text-align: center;
        }

        .toast-copy.show { opacity: 1; }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(41, 38, 27, 0.45);
            justify-content: center;
            align-items: center;
            z-index: 1000;
            padding: 16px;
        }

        .modal-overlay.active {
            display: flex;
            animation: fade 0.15s ease;
        }

        .modal-box {
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 24px;
            border-radius: 20px;
            max-width: 440px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            animation: pop 0.18s ease;
        }

        .modal-box h3 {
            font-family: 'Source Serif 4', Georgia, serif;
            margin: 0 0 12px 0;
            color: var(--text-main);
            font-size: 20px;
            font-weight: 500;
        }

        .modal-textarea {
            width: 100%;
            height: 250px;
            font-family: 'Inter', monospace;
            background: var(--item-hover);
            color: var(--text-main);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px;
            font-size: 12px;
            resize: none;
            outline: none;
        }

        @keyframes fade {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes pop {
            from { opacity: 0; transform: translateY(6px) scale(0.98); }
            to { opacity: 1; transform: none; }
        }

        .loading-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(41, 38, 27, 0.45);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            justify-content: center;
            align-items: center;
            z-index: 1001;
            padding: 16px;
        }

        .loading-overlay.active {
            display: flex;
            animation: fade 0.15s ease;
        }

        .loading-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            min-width: 200px;
            padding: 28px 32px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            font-size: 14px;
            font-weight: 500;
        }

        .spinner {
            width: 44px;
            height: 44px;
            border: 4px solid var(--accent-soft);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 576px) {
            body { padding: 4px 8px 8px; }
            .container { padding: 12px; border-radius: 12px; }
            .btn-sales-actions { gap: 6px; }
            .btn-sales-actions > button {
                min-width: 0;
                padding: 10px 8px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <?= $message ?>

    <form action="" method="POST" id="mainForm">
        <input type="hidden" name="action" id="form_action" value="save">

        <div class="table-responsive" id="tableResponsive">
            <table>
                <thead>
                    <tr>
                        <th rowspan="2" class="sticky-col-1">Slot Item</th>
                        <th rowspan="2" class="sticky-col-2">Target Qty</th>
                        <?php foreach ($days as $day): ?>
                            <th colspan="3" class="bg-day" onclick="copyDayReport('<?= $day ?>')" title="Klik untuk menyalin laporan hari <?= $day ?>"><?= $day ?> 📋</th>
                        <?php endforeach; ?>
                        <th rowspan="2" class="bg-summary">Total Sales</th>
                        <th rowspan="2" class="bg-summary">ACV Sales</th>
                    </tr>
                    <tr>
                        <?php for ($i = 0; $i < 7; $i++): ?>
                            <th>Shift 1</th>
                            <th>Shift 2</th>
                            <th class="bg-total">Total</th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <?php for ($row = 0; $row < $initialRowCount; $row++):
                        $itemVal   = $formData[$row]['slot_item'] ?? '';
                        $targetVal = isset($formData[$row]['target_qty']) && $formData[$row]['target_qty'] > 0 ? $formData[$row]['target_qty'] : '';
                    ?>
                    <tr id="row_<?= $row ?>">
                        <td class="sticky-col-1">
                            <input type="text" name="items[<?= $row ?>][slot_item]" id="slot_item_<?= $row ?>" value="<?= htmlspecialchars($itemVal) ?>" placeholder="Slot <?= $row + 1 ?>">
                        </td>
                        <td class="sticky-col-2">
                            <input type="number" name="items[<?= $row ?>][target_qty]" class="target-qty" id="target_qty_<?= $row ?>" value="<?= $targetVal ?>" placeholder="0" min="0" oninput="calculateRow(<?= $row ?>)">
                        </td>

                        <?php foreach ($days as $day):
                            $s1 = isset($formData[$row]['sales'][$day]['shift_1']) && $formData[$row]['sales'][$day]['shift_1'] > 0 ? $formData[$row]['sales'][$day]['shift_1'] : '';
                            $s2 = isset($formData[$row]['sales'][$day]['shift_2']) && $formData[$row]['sales'][$day]['shift_2'] > 0 ? $formData[$row]['sales'][$day]['shift_2'] : '';
                        ?>
                            <td><input type="number" name="items[<?= $row ?>][sales][<?= $day ?>][shift_1]" class="shift-input row-<?= $row ?> day-<?= $day ?>" id="shift1_<?= $row ?>_<?= $day ?>" value="<?= $s1 ?>" placeholder="0" min="0" oninput="calculateRow(<?= $row ?>)"></td>
                            <td><input type="number" name="items[<?= $row ?>][sales][<?= $day ?>][shift_2]" class="shift-input row-<?= $row ?> day-<?= $day ?>" id="shift2_<?= $row ?>_<?= $day ?>" value="<?= $s2 ?>" placeholder="0" min="0" oninput="calculateRow(<?= $row ?>)"></td>
                            <td class="bg-total"><input type="number" id="total_<?= $row ?>_<?= $day ?>" placeholder="0" readonly></td>
                        <?php endforeach; ?>

                        <td class="bg-summary"><input type="number" id="grand_total_<?= $row ?>" placeholder="0" readonly></td>
                        <td class="bg-summary"><input type="text" id="acv_sales_<?= $row ?>" placeholder="0%" style="width: 55px;" readonly></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>

        <div class="btn-sales-actions">
            <button type="button" onclick="addNewRow()" class="btn-add">+ Tambah Baris</button>
            <button type="submit" onclick="setAction('save')" class="btn-submit" id="btnSave">Simpan Data</button>
            <button type="button" class="btn-clear-table" id="btnClearTable">Hapus Isi Tabel</button>
        </div>

        <div class="warning-banner-sales <?= $clear_message ? 'show' : '' ?>" id="warningBannerSales" role="alert">
            <span id="warningBannerText"><?= htmlspecialchars($clear_message ?? '') ?></span>
            <button type="button" class="warning-banner-close" id="btnCloseWarningBanner" aria-label="Tutup peringatan">&times;</button>
        </div>
    </form>
</div>

<!-- Custom Modal Laporan Salin Otomatis -->
<div class="modal-overlay" id="modalCopy">
    <div class="modal-box">
        <h3 id="modalTitle">Hasil Laporan</h3>
        <textarea id="modalTextarea" class="modal-textarea" readonly></textarea>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Data -->
<div class="modal-overlay-sales" id="confirmClearModalSales" role="dialog" aria-modal="true" aria-labelledby="confirmClearTitle">
    <div class="modal-card-sales">
        <button type="button" class="btn-modal-close-x-sales" id="btnCloseConfirmModal">&times;</button>
        <div class="confirm-title" id="confirmClearTitle">Peringatan Hapus Isi Tabel</div>
        <p class="confirm-desc">
            Seluruh data sales paling murah toko <strong><?= htmlspecialchars($kode_toko . ' - ' . $nama_toko) ?></strong> akan langsung dihapus permanen dari database. Masukkan kode toko sebagai kode akses untuk melanjutkan:
        </p>
        <form action="" method="POST" id="deleteForm">
            <input type="hidden" name="action" value="delete">
            <div class="access-code-group">
                <label for="accessCodeInput" class="access-code-label">Kode Akses (Kode Toko)</label>
                <input type="text" name="access_code" id="accessCodeInput" class="access-code-input" placeholder="Masukkan kode toko" autocomplete="off">
                <span class="access-code-error" id="accessCodeError" role="alert">Kode akses tidak valid. Masukkan kode toko yang sedang login untuk melanjutkan.</span>
            </div>
            <div class="confirm-actions">
                <button type="button" class="btn-confirm-cancel" id="btnCancelClear">Batal</button>
                <button type="submit" class="btn-confirm-danger" id="btnConfirmClear">Hapus Sekarang</button>
            </div>
        </form>
    </div>
</div>

<div class="toast-copy" id="toastCopy"></div>

<div class="loading-overlay" id="loadingOverlay" role="status">
    <div class="loading-card">
        <div class="spinner"></div>
        <span id="loadingText">Menyimpan data...</span>
    </div>
</div>

<script>
const ACTIVE_STORE_CODE = <?= json_encode($kode_toko) ?>;
const ACTIVE_STORE_NAME = <?= json_encode($nama_toko) ?>;
const btnSave = document.getElementById('btnSave');

function setLoading(isLoading, messageText) {
    const loadingText = document.getElementById('loadingText');
    if (loadingText && messageText) {
        loadingText.textContent = messageText;
    }
    document.getElementById('loadingOverlay').classList.toggle('active', isLoading);
    btnSave.disabled = isLoading;
    btnSave.textContent = isLoading ? 'Menyimpan...' : 'Simpan Data';
}

document.getElementById('mainForm').addEventListener('submit', function(e) {
    if (btnSave.disabled) {
        e.preventDefault();
        return;
    }
    setLoading(true, 'Menyimpan data...');
});

const DELETE_CODE = <?= json_encode($deleteCode) ?>;
const btnClearTable = document.getElementById('btnClearTable');
const confirmClearModal = document.getElementById('confirmClearModalSales');
const btnCloseConfirmModal = document.getElementById('btnCloseConfirmModal');
const btnCancelClear = document.getElementById('btnCancelClear');
const btnConfirmClear = document.getElementById('btnConfirmClear');
const accessCodeInput = document.getElementById('accessCodeInput');
const accessCodeError = document.getElementById('accessCodeError');
const warningBannerSales = document.getElementById('warningBannerSales');
const warningBannerText = document.getElementById('warningBannerText');
const btnCloseWarningBanner = document.getElementById('btnCloseWarningBanner');

function showToastMessage(message) {
    const toast = document.getElementById('toastCopy');
    if (toast) {
        toast.textContent = message;
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
}

function showWarningBanner(message) {
    if (warningBannerText) {
        warningBannerText.textContent = message;
    }
    if (warningBannerSales) {
        warningBannerSales.classList.add('show');
    }
}

function openConfirmModal() {
    if (!confirmClearModal) return;
    if (accessCodeInput) accessCodeInput.value = '';
    if (accessCodeError) accessCodeError.classList.remove('show');
    confirmClearModal.classList.add('active');
    setTimeout(() => {
        if (accessCodeInput) accessCodeInput.focus();
    }, 50);
}

function closeConfirmModal() {
    if (confirmClearModal) confirmClearModal.classList.remove('active');
}

if (btnClearTable) btnClearTable.addEventListener('click', openConfirmModal);
if (btnCloseConfirmModal) btnCloseConfirmModal.addEventListener('click', closeConfirmModal);
if (btnCancelClear) btnCancelClear.addEventListener('click', closeConfirmModal);

if (confirmClearModal) {
    confirmClearModal.addEventListener('click', function(e) {
        if (e.target === confirmClearModal) closeConfirmModal();
    });
}

if (accessCodeInput) {
    accessCodeInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (btnConfirmClear) btnConfirmClear.click();
        }
    });
}

document.getElementById('deleteForm').addEventListener('submit', function(e) {
    const enteredCode = accessCodeInput ? accessCodeInput.value.trim().toUpperCase() : '';
    if (enteredCode !== DELETE_CODE) {
        e.preventDefault();
        if (accessCodeError) accessCodeError.classList.add('show');
        const errMsg = 'Peringatan: Kode akses salah! Penghapusan data dibatalkan.';
        showWarningBanner(errMsg);
        showToastMessage(errMsg);
        if (accessCodeInput) accessCodeInput.focus();
        return;
    }
    if (accessCodeError) accessCodeError.classList.remove('show');
    if (btnConfirmClear) btnConfirmClear.disabled = true;
    closeConfirmModal();
    setLoading(true, 'Menghapus isi tabel...');
});

if (btnCloseWarningBanner && warningBannerSales) {
    btnCloseWarningBanner.addEventListener('click', function() {
        warningBannerSales.classList.remove('show');
    });
}

window.addEventListener('pageshow', function() {
    setLoading(false, 'Menyimpan data...');
    if (btnConfirmClear) btnConfirmClear.disabled = false;
});

let totalRows = <?= $initialRowCount ?>;
const days = ['Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Senin', 'Selasa', 'Rabu'];

function calculateRow(rowIndex) {
    let grandTotal = 0;

    days.forEach(day => {
        let inputs = document.querySelectorAll('.row-' + rowIndex + '.day-' + day);
        let dayTotal = 0;
        inputs.forEach(input => {
            dayTotal += parseInt(input.value) || 0;
        });
        let totalInput = document.getElementById('total_' + rowIndex + '_' + day);
        if (totalInput) totalInput.value = dayTotal > 0 ? dayTotal : '';
        grandTotal += dayTotal;
    });

    let grandTotalInput = document.getElementById('grand_total_' + rowIndex);
    if (grandTotalInput) grandTotalInput.value = grandTotal > 0 ? grandTotal : '';

    let targetQtyInput = document.getElementById('target_qty_' + rowIndex);
    let acvInput = document.getElementById('acv_sales_' + rowIndex);

    if (targetQtyInput && acvInput) {
        let targetQty = parseInt(targetQtyInput.value) || 0;
        if (targetQty > 0) {
            let acvSales = ((grandTotal / targetQty) * 100).toFixed(1);
            acvInput.value = acvSales + '%';
        } else {
            acvInput.value = '';
        }
    }
}

function addNewRow() {
    let tbody = document.getElementById('tableBody');
    let row = totalRows;
    let tr = document.createElement('tr');
    tr.id = 'row_' + row;

    let html = `
        <td class="sticky-col-1">
            <input type="text" name="items[${row}][slot_item]" id="slot_item_${row}" placeholder="Slot ${row + 1}">
        </td>
        <td class="sticky-col-2">
            <input type="number" name="items[${row}][target_qty]" class="target-qty" id="target_qty_${row}" placeholder="0" min="0" oninput="calculateRow(${row})">
        </td>
    `;

    days.forEach(day => {
        html += `
            <td><input type="number" name="items[${row}][sales][${day}][shift_1]" class="shift-input row-${row} day-${day}" id="shift1_${row}_${day}" placeholder="0" min="0" oninput="calculateRow(${row})"></td>
            <td><input type="number" name="items[${row}][sales][${day}][shift_2]" class="shift-input row-${row} day-${day}" id="shift2_${row}_${day}" placeholder="0" min="0" oninput="calculateRow(${row})"></td>
            <td class="bg-total"><input type="number" id="total_${row}_${day}" placeholder="0" readonly></td>
        `;
    });

    html += `
        <td class="bg-summary"><input type="number" id="grand_total_${row}" placeholder="0" readonly></td>
        <td class="bg-summary"><input type="text" id="acv_sales_${row}" placeholder="0%" style="width: 55px;" readonly></td>
    `;

    tr.innerHTML = html;
    tbody.appendChild(tr);
    totalRows++;
}

function copyDayReport(day) {
    let text = `*${ACTIVE_STORE_CODE} - ${ACTIVE_STORE_NAME}*\n`;
    let validItemIndex = 1;
    let slotCount = 0;

    for (let row = 0; row < totalRows; row++) {
        let slotItemEl = document.getElementById('slot_item_' + row);
        if (!slotItemEl) continue;

        let slotItem = slotItemEl.value.trim();
        if (slotItem === '') continue;

        let targetQty = parseInt(document.getElementById('target_qty_' + row).value) || 0;
        let s1 = parseInt(document.getElementById('shift1_' + row + '_' + day).value) || 0;
        let s2 = parseInt(document.getElementById('shift2_' + row + '_' + day).value) || 0;
        let dayTotal = parseInt(document.getElementById('total_' + row + '_' + day).value) || 0;
        let grandTotal = parseInt(document.getElementById('grand_total_' + row).value) || 0;
        let acvVal = 0;

        if (targetQty > 0) {
            acvVal = Math.round((grandTotal / targetQty) * 100);
        }

        let isTargetReached = acvVal >= 100;
        if (isTargetReached) {
            slotCount++;
        }

        text += `${validItemIndex}. ${slotItem}_${targetQty}_${s1}_${s2}_${dayTotal}_${grandTotal}_${acvVal}%${isTargetReached ? '✅' : ''}\n`;
        validItemIndex++;
    }

    text += `Acv Slot : ${slotCount}`;

    navigator.clipboard.writeText(text).then(() => {
        document.getElementById('modalTitle').innerText = 'Laporan Hari ' + day + ' ( Berhasil Disalin! )';
        document.getElementById('modalTextarea').value = text;
        let modal = document.getElementById('modalCopy');
        modal.classList.add('active');

        setTimeout(() => {
            modal.classList.remove('active');
        }, 2000);
    }).catch(err => {
        alert("Gagal menyalin otomatis: " + err);
    });
}

document.getElementById('modalCopy').addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.remove('active');
    }
});

function setAction(actionName) {
    document.getElementById('form_action').value = actionName;
}

window.addEventListener('DOMContentLoaded', function() {
    for (let i = 0; i < totalRows; i++) {
        calculateRow(i);
    }

    const dayMap = {
        'Sunday': 'Minggu',
        'Monday': 'Senin',
        'Tuesday': 'Selasa',
        'Wednesday': 'Rabu',
        'Thursday': 'Kamis',
        'Friday': 'Jumat',
        'Saturday': 'Sabtu'
    };

    let options = { timeZone: 'Asia/Jakarta', weekday: 'long' };
    let englishDay = new Intl.DateTimeFormat('en-US', options).format(new Date());
    let currentDay = dayMap[englishDay] || 'Kamis';

    let thElements = document.querySelectorAll('th.bg-day');
    thElements.forEach(th => {
        if (th.innerText.includes(currentDay)) {
            let container = document.getElementById('tableResponsive');
            if (container) {
                let targetLeft = th.offsetLeft - 185;
                container.scrollTo({ left: targetLeft, behavior: 'smooth' });
            }
        }
    });

    <?php if ($clear_message): ?>
    showToastMessage(<?= json_encode($clear_message) ?>);
    <?php endif; ?>
});
</script>

</body>
</html>