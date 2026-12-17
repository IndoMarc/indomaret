<?php
/**
 * Pencarian Data Produk
 */

const JSON_FILE = __DIR__ . '/data_barcode.json';
const PER_PAGE  = 1;

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/**
 * Helper untuk mengubah data string berpemisah koma atau array menjadi array bersih
 */
function parseFieldToArray($val): array {
    if (is_array($val)) {
        $res = [];
        foreach ($val as $item) {
            foreach (explode(',', (string)$item) as $sub) {
                $trimmed = trim($sub);
                if ($trimmed !== '' && strtoupper($trimmed) !== 'N/A') {
                    $res[] = $trimmed;
                }
            }
        }
        return array_values(array_unique($res));
    }

    $res = [];
    foreach (explode(',', (string)$val) as $sub) {
        $trimmed = trim($sub);
        if ($trimmed !== '' && strtoupper($trimmed) !== 'N/A') {
            $res[] = $trimmed;
        }
    }
    return array_values(array_unique($res));
}

/**
 * Memuat dan menormalisasi isi data_barcode.json per PLUMD
 */
function loadBarcodeData(string $jsonPath, ?string &$errMsg = null): array {
    if (!is_file($jsonPath)) {
        $errMsg = 'File JSON tidak ditemukan: ' . basename($jsonPath);
        return [];
    }

    $content = file_get_contents($jsonPath);
    $decoded = json_decode($content, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        $errMsg = 'File JSON tidak valid: ' . json_last_error_msg();
        return [];
    }

    // Dukung format {"success": true, "data": [...]} maupun array langsung [...]
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        $rows = $decoded['data'];
    } elseif (array_is_list($decoded)) {
        $rows = $decoded;
    } else {
        $errMsg = 'Struktur JSON tidak sesuai (key "data" tidak ditemukan).';
        return [];
    }

    $grouped = [];

    foreach ($rows as $idx => $item) {
        if (!is_array($item)) continue;

        $plu = trim((string)($item['PLUMD'] ?? $item['plu'] ?? ''));
        if ($plu === '') {
            $plu = 'ITEM_' . $idx;
        }

        $desc = trim((string)($item['DESC2'] ?? $item['deskripsi'] ?? ''));
        if (strtoupper($desc) === 'N/A') {
            $desc = '';
        }

        $barcodes = parseFieldToArray($item['BARCD'] ?? $item['barcode'] ?? '');

        if (!isset($grouped[$plu])) {
            $grouped[$plu] = [
                'plu'       => $plu,
                'deskripsi' => $desc,
                'barcode'   => [],
            ];
        }

        if ($grouped[$plu]['deskripsi'] === '' && $desc !== '') {
            $grouped[$plu]['deskripsi'] = $desc;
        }

        foreach ($barcodes as $bc) {
            if (!in_array($bc, $grouped[$plu]['barcode'], true)) {
                $grouped[$plu]['barcode'][] = $bc;
            }
        }
    }

    return array_values($grouped);
}

$q    = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$error = null;
$hasil = [];
$total = 0;

$raw_data = loadBarcodeData(JSON_FILE, $error);

$is_searched = ($q !== '');

if ($is_searched && $error === null) {
    $keywords = preg_split('/[\s\n\r]+/', mb_strtolower($q));
    $keywords = array_filter($keywords, function($k) { return $k !== ''; });

    foreach ($raw_data as $row) {
        $match_text = true;
        if (!empty($keywords)) {
            $bc_str = implode(' ', $row['barcode']);
            $haystack = mb_strtolower($row['plu'] . ' ' . $bc_str . ' ' . $row['deskripsi']);
            $matched_any = false;
            foreach ($keywords as $kw) {
                if (mb_strpos($haystack, $kw) !== false) {
                    $matched_any = true;
                    break;
                }
            }
            $match_text = $matched_any;
        }

        if ($match_text) {
            $hasil[] = $row;
        }
    }

    $total = count($hasil);
}

$totalPages = max(1, (int)ceil($total / PER_PAGE));
$page       = min($page, $totalPages);
$tampil     = array_slice($hasil, ($page - 1) * PER_PAGE, PER_PAGE);

function url(array $over = []): string {
    global $q, $page;
    return '?' . http_build_query(array_merge([
        'q' => $q,
        'page' => $page
    ], $over));
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Referrer Policy agar gambar dari CDN eksternal dapat dimuat dengan baik -->
<meta name="referrer" content="no-referrer">
<title>Scan ITT PJR</title>
<!-- Google Fonts (Inter & Source Serif 4) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&display=swap" rel="stylesheet">
<!-- Pustaka JsBarcode untuk merender barcode format Code 128 -->
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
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
        --item-bg: #30302e;
        --item-hover: #3a3a37;
        --shadow: 0 1px 2px rgba(0, 0, 0, 0.2), 0 4px 16px rgba(0, 0, 0, 0.2);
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
    color: var(--text-main);
    min-height: 100vh;
    padding: 20px 16px;
    -webkit-font-smoothing: antialiased;
}

.wrap {
    max-width: 600px;
    margin: 0 auto;
    padding: 0 0 24px;
}

.nb-note {
    max-width: 600px;
    margin: 0 auto 48px;
    text-align: center;
    font-size: 13px;
    line-height: 1.5;
    color: var(--text-sub);
}

.nb-note strong {
    color: var(--accent);
    font-weight: 600;
}

form.search-form {
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 16px;
    box-shadow: var(--shadow);
}

textarea.search-input {
    width: 100%;
    border: 1px solid var(--border-strong);
    border-radius: 10px;
    padding: 11px 14px;
    background: var(--item-bg);
    color: var(--text-main);
    font: inherit;
    outline: 0;
    resize: vertical;
    min-height: 70px;
}
textarea.search-input:focus {
    border-color: var(--accent);
}

.btn-row {
    display: flex;
    gap: 10px;
    margin-top: 4px;
}
a.btn-reset {
    flex: 1;
    background: transparent;
    color: var(--text-main);
    border: 1px solid var(--border-strong);
    border-radius: 10px;
    padding: 11px 20px;
    font: inherit;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    font-weight: 500;
    transition: background 0.2s ease, border-color 0.2s ease;
}
a.btn-reset:hover {
    background: var(--item-hover);
}
button.btn-submit {
    flex: 2;
    background: var(--accent);
    color: #ffffff;
    border: 1px solid transparent;
    border-radius: 10px;
    padding: 11px 20px;
    font: inherit;
    cursor: pointer;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: background 0.2s ease, opacity 0.2s ease;
}
button.btn-submit:hover:not(:disabled) {
    background: var(--accent-hover);
}
button.btn-submit:disabled {
    opacity: 0.75;
    cursor: not-allowed;
}

.spinner {
    display: none;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.35);
    border-top-color: #ffffff;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
}

button.btn-submit.is-loading .spinner {
    display: inline-block;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.hint {
    text-align: center;
    color: var(--text-sub);
    font-size: 14px;
    margin-top: 16px;
}

.modal-overlay {
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(41, 38, 27, 0.45);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    padding: 16px;
    overflow-y: auto;
}

.modal-content-wrapper {
    display: flex;
    align-items: center;
    gap: 16px;
    max-width: 520px;
    width: 100%;
    position: relative;
}

nav.side-pager {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 10px;
    min-width: 50px;
    flex-shrink: 0;
}
nav.side-pager a, nav.side-pager span.page-info, nav.side-pager span.off {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid var(--border);
    background: var(--card-bg);
    color: var(--text-main);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 600;
    box-shadow: var(--shadow);
}
nav.side-pager a:hover {
    border-color: var(--accent);
    color: var(--accent);
    background: var(--item-hover);
}
nav.side-pager .off {
    opacity: 0.3;
    cursor: not-allowed;
}
nav.side-pager span.page-info {
    font-size: 10px;
    font-weight: 600;
    color: var(--text-sub);
    line-height: 1.1;
    text-align: center;
    border-radius: 12px;
    background: var(--item-bg);
    padding: 4px;
    width: 44px;
    height: auto;
    border: 1px solid var(--border);
}

.card {
    flex: 1;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 28px 24px 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    text-align: center;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    position: relative;
}

.btn-close-modal {
    position: absolute;
    top: 14px;
    right: 16px;
    background: var(--item-bg);
    border: 1px solid var(--border);
    color: var(--text-main);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
}
.btn-close-modal:hover {
    background: var(--accent-soft);
    color: var(--accent);
    border-color: var(--accent);
}

.card-content {
    display: flex;
    flex-direction: column;
    gap: 16px;
    align-items: center;
    margin-top: 10px;
}

.product-img {
    max-width: 140px;
    height: auto;
    object-fit: contain;
    border-radius: 8px;
    background: #ffffff;
    padding: 4px;
    border: 1px solid var(--border);
}

.val-plu {
    font-size: 11px;
    color: var(--text-sub);
}

.val-deskripsi {
    font-family: 'Source Serif 4', Georgia, serif;
    font-size: 15px;
    font-weight: 500;
    line-height: 1.3;
    margin: 2px 0;
    color: var(--text-main);
}

.barcode-wrapper {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: center;
    margin: 4px 0;
    width: 100%;
}
.barcode-item {
    background: #ffffff !important;
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid var(--border);
    display: inline-block;
}
.barcode-item svg {
    display: block;
    max-width: 100%;
    height: auto;
}
.extra-barcodes {
    display: none;
    flex-direction: column;
    gap: 8px;
    align-items: center;
    width: 100%;
}
.btn-toggle-barcode {
    background: var(--item-bg);
    border: 1px solid var(--border);
    color: var(--text-main);
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 11px;
    cursor: pointer;
    margin-top: 4px;
    font-weight: 500;
}
.btn-toggle-barcode:hover {
    background: var(--item-hover);
    border-color: var(--border-strong);
}

.empty {
    text-align: center;
    color: var(--text-sub);
    padding: 40px 0;
}
.error {
    max-width: 100%;
    margin: 24px auto;
    background: #fbeae5;
    color: #b3402a;
    padding: 12px 16px;
    border-radius: 12px;
    text-align: center;
}
</style>
</head>
<body>
<div class="wrap">
  <form class="search-form" method="get" action="">
    <textarea class="search-input" name="q" placeholder="Ketik PLU, atau Nama Produk ( Dipisah spasi atau enter )..." autofocus><?= e($q) ?></textarea>

    <div class="btn-row">
      <a href="?" class="btn-reset">Reset</a>
      <button type="submit" class="btn-submit" id="btnSubmit">
        <span class="spinner" aria-hidden="true"></span>
        <span class="btn-text">Cek Barcode</span>
      </button>
    </div>
  </form>

  <?php if (!$is_searched): ?>
    <p class="hint">Silakan masukkan kata kunci lalu klik <b>Cek Barcode</b>.</p>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="error"><?= e($error) ?></div>

  <?php elseif ($is_searched): ?>
    <?php if ($total === 0): ?>
      <div class="empty">Tidak ada data produk yang cocok dengan kata kunci pencarian tersebut.</div>
    <?php else: ?>

      <div class="modal-overlay" id="modalOverlay">
        <div class="modal-content-wrapper">

          <nav class="side-pager" aria-label="Navigasi halaman">
            <?php if ($page < $totalPages): ?>
              <a id="next-btn" class="side-nav-btn" href="<?= e(url(['page' => $page + 1])) ?>" title="Next">»</a>
            <?php else: ?>
              <span class="off">»</span>
            <?php endif; ?>

            <span class="page-info"><?= $page ?><br>dari<br><?= $totalPages ?></span>

            <?php if ($page > 1): ?>
              <a id="prev-btn" class="side-nav-btn" href="<?= e(url(['page' => $page - 1])) ?>" title="Prev">«</a>
            <?php else: ?>
              <span class="off">«</span>
            <?php endif; ?>
          </nav>

          <?php foreach ($tampil as $r): ?>
            <article class="card">
              <button type="button" class="btn-close-modal" onclick="closeModal()" title="Tutup">✕</button>

              <div class="card-content">
                <?php $curr_plu = trim((string)($r['plu'] ?? '')); ?>
                <?php if (!empty($curr_plu)): ?>
                  <img class="product-img"
                       src="https://cdn-klik.klikindomaret.com/klik-catalog/product/<?= e($curr_plu) ?>_1.jpg"
                       alt="Produk <?= e($curr_plu) ?>"
                       onerror="this.style.display='none';">
                <?php endif; ?>

                <div class="val-plu"><?= e($r['plu'] ?? '') ?></div>
                <div class="val-deskripsi"><?= e($r['deskripsi'] ?? '') ?></div>

                <?php $bc_list = $r['barcode'] ?? []; ?>
                <?php if (!empty($bc_list)): ?>
                  <div class="barcode-wrapper">
                    <div class="barcode-item">
                      <svg class="barcode-svg"
                           jsbarcode-value="<?= e($bc_list[0]) ?>"
                           jsbarcode-format="CODE128"
                           jsbarcode-height="45"
                           jsbarcode-fontSize="13"
                           jsbarcode-background="#ffffff"
                           jsbarcode-lineColor="#1f1e1d">
                      </svg>
                    </div>

                    <?php if (count($bc_list) > 1): ?>
                      <?php $extraId = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($r['plu'] ?? 'item')); ?>
                      <div class="extra-barcodes" id="extraBarcodes-<?= e($extraId) ?>">
                        <?php for ($i = 1; $i < count($bc_list); $i++): ?>
                          <div class="barcode-item">
                            <svg class="barcode-svg"
                                 jsbarcode-value="<?= e($bc_list[$i]) ?>"
                                 jsbarcode-format="CODE128"
                                 jsbarcode-height="45"
                                 jsbarcode-fontSize="13"
                                 jsbarcode-background="#ffffff"
                                 jsbarcode-lineColor="#1f1e1d">
                            </svg>
                          </div>
                        <?php endfor; ?>
                      </div>
                      <button type="button" class="btn-toggle-barcode" onclick="toggleBarcodes('<?= e($extraId) ?>', this)">
                        Tampilkan Barcode Lainnya (<?= count($bc_list) - 1 ?>)
                      </button>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>

        </div>
      </div>

    <?php endif; ?>
  <?php endif; ?>
</div>

<p class="nb-note"><strong>NB :</strong> Barcode produk ada yang kartonan dan satuan jadi jangan asal scan ke POS kasir</p>

<script>
  document.addEventListener("DOMContentLoaded", function() {
    JsBarcode(".barcode-svg").init();
  });

  const searchForm = document.querySelector('.search-form');
  const btnSubmit = document.getElementById('btnSubmit');

  if (searchForm && btnSubmit) {
    searchForm.addEventListener('submit', function() {
      btnSubmit.classList.add('is-loading');
      btnSubmit.disabled = true;
      const btnText = btnSubmit.querySelector('.btn-text');
      if (btnText) btnText.textContent = 'Mencari...';
    });
  }

  window.addEventListener('pageshow', function(event) {
    if (event.persisted && btnSubmit) {
      btnSubmit.classList.remove('is-loading');
      btnSubmit.disabled = false;
      const btnText = btnSubmit.querySelector('.btn-text');
      if (btnText) btnText.textContent = 'Cek Barcode';
    }
  });

  function closeModal() {
    const modal = document.getElementById('modalOverlay');
    if (modal) {
      modal.style.display = 'none';
    }
  }

  function toggleBarcodes(idKey, btn) {
    const extraDiv = document.getElementById('extraBarcodes-' + idKey);
    if (!extraDiv) return;
    if (extraDiv.style.display === 'flex' || extraDiv.style.display === 'block') {
      extraDiv.style.display = 'none';
      btn.textContent = btn.textContent.replace('Sembunyikan', 'Tampilkan');
    } else {
      extraDiv.style.display = 'flex';
      btn.textContent = btn.textContent.replace('Tampilkan', 'Sembunyikan');
      setTimeout(() => {
        JsBarcode("#extraBarcodes-" + idKey + " .barcode-svg").init();
      }, 50);
    }
  }

  document.addEventListener('keydown', function(event) {
    if (['TEXTAREA', 'SELECT', 'INPUT'].includes(document.activeElement.tagName)) {
      return;
    }

    const isVolumeUp = event.key === 'AudioVolumeUp' || event.code === 'AudioVolumeUp' || event.key === 'ArrowUp';
    const isVolumeDown = event.key === 'AudioVolumeDown' || event.code === 'AudioVolumeDown' || event.key === 'ArrowDown';

    if (isVolumeUp) {
      const nextBtn = document.getElementById('next-btn');
      if (nextBtn) {
        event.preventDefault();
        nextBtn.click();
      }
    } else if (isVolumeDown) {
      const prevBtn = document.getElementById('prev-btn');
      if (prevBtn) {
        event.preventDefault();
        prevBtn.click();
      }
    }
  });
</script>
</body>
</html>
