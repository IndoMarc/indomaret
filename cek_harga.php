<?php

const JSON_FILE = __DIR__ . '/data_produk.json'; // ganti jika nama file berbeda
const PER_PAGE  = 15;

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$q    = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$error = null;
$hasil = [];
$total = 0;

if ($q !== '') {
    if (!is_file(JSON_FILE)) {
        $error = 'File JSON tidak ditemukan: ' . basename(JSON_FILE);
    } else {
        $data = json_decode(file_get_contents(JSON_FILE), true);
        if (!is_array($data)) {
            $error = 'File JSON tidak valid.';
        } else {
            // Semua kata harus cocok (AND) pada plu / barcode / deskripsi
            $kata = preg_split('/\s+/', mb_strtolower($q));
            foreach ($data as $row) {
                $hay = mb_strtolower(($row['plu'] ?? '') . ' ' . ($row['barcode'] ?? '') . ' ' . ($row['deskripsi'] ?? ''));
                $ok = true;
                foreach ($kata as $k) {
                    if ($k !== '' && mb_strpos($hay, $k) === false) { $ok = false; break; }
                }
                if ($ok) $hasil[] = $row;
            }
            $total = count($hasil);
        }
    }
}

$totalPages = max(1, (int)ceil($total / PER_PAGE));
$page       = min($page, $totalPages);
$tampil     = array_slice($hasil, ($page - 1) * PER_PAGE, PER_PAGE);

function url(array $over = []): string {
    global $q, $page;
    return '?' . http_build_query(array_merge(['q' => $q, 'page' => $page], $over));
}
function rp($n): string { return number_format((float)$n, 0, ',', '.'); }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Cek Harga Produk</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<style>
:root{
  --bg: #faf9f5;
  --surface: #ffffff;
  --surface-muted: #f4f2ea;
  --border: #e8e6dc;
  --border-strong: #d6d3c4;
  --text: #29261b;
  --muted: #6f6d63;
  --accent: #c96442;
  --accent-hover: #b5573a;
  --accent-soft: #f4e9e2;
  --promo: #2d7a4f;
  --promo-bg: #e9f5ee;
  --danger: #d9534f;
  --danger-bg: rgba(217, 83, 79, 0.12);
  --overlay-bg: rgba(41, 38, 27, 0.62);
}

@media (prefers-color-scheme: dark){
  :root{
    --bg: #262624;
    --surface: #30302e;
    --surface-muted: #2a2a28;
    --border: #3d3d3a;
    --border-strong: #52514d;
    --text: #f0eee6;
    --muted: #a8a69b;
    --accent: #d97757;
    --accent-hover: #e48a6b;
    --accent-soft: #3d332e;
    --promo: #7fd1a1;
    --promo-bg: #22352b;
    --danger: #e57373;
    --danger-bg: rgba(229, 115, 115, 0.16);
    --overlay-bg: rgba(0, 0, 0, 0.72);
  }
}

*{box-sizing:border-box;margin:0;padding:0;}
html{-webkit-text-size-adjust:100%;}
body{
  background:var(--bg);
  color:var(--text);
  font-family:'Inter',system-ui,-apple-system,sans-serif;
  font-size:15px;
  line-height:1.45;
  min-height:100dvh;
  -webkit-font-smoothing:antialiased;
}

.wrap{
  max-width:960px;
  margin:0 auto;
  padding:max(14px,env(safe-area-inset-top)) 14px calc(56px + env(safe-area-inset-bottom));
}

.topbar{
  position:sticky;
  top:0;
  z-index:20;
  background:color-mix(in srgb, var(--bg) 88%, transparent);
  backdrop-filter:blur(10px);
  padding:6px 0 12px;
}

form.search{
  display:flex;
  align-items:center;
  gap:6px;
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:14px;
  padding:5px 5px 5px 14px;
  transition:border-color .15s,box-shadow .15s;
}
form.search:focus-within{
  border-color:var(--accent);
  box-shadow:0 0 0 3px var(--accent-soft);
}
form.search svg.search-icon{flex:none;color:var(--muted);}
form.search input{
  flex:1;
  min-width:0;
  border:0;
  outline:0;
  background:transparent;
  color:var(--text);
  font:inherit;
  font-size:16px;
  padding:8px 0;
}
form.search input::placeholder{color:var(--muted);}

button,.btn{
  font:inherit;
  border:0;
  cursor:pointer;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:6px;
  border-radius:10px;
  min-height:42px;
  min-width:42px;
  padding:0 12px;
  background:var(--accent);
  color:#fff;
  text-decoration:none;
  transition:background .15s;
  touch-action:manipulation;
}
button:hover,.btn:hover{background:var(--accent-hover);}

.meta-bar{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:8px;
  margin:4px 2px 14px;
  font-size:13px;
  color:var(--muted);
}
.hint{text-align:center;color:var(--muted);font-size:13.5px;padding:44px 12px;}

.grid{
  display:grid;
  grid-template-columns:1fr;
  gap:10px;
}
@media (min-width:640px){
  .grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;}
}

.card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:14px;
  padding:14px;
  display:flex;
  flex-direction:column;
  gap:10px;
}

.card-top{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:8px;
}
.plu{
  font-size:12px;
  font-weight:600;
  color:var(--muted);
  letter-spacing:.02em;
}
.badge-promo{
  font-size:11px;
  font-weight:600;
  color:var(--promo);
  background:var(--promo-bg);
  padding:2px 8px;
  border-radius:999px;
}

.card-main{
  display:flex;
  align-items:flex-start;
  gap:12px;
}
.card-info{
  flex:1;
  min-width:0;
}
.desk{
  font-size:15px;
  font-weight:600;
  color:var(--text);
  overflow-wrap:anywhere;
  margin-bottom:6px;
}
.price-row{
  display:flex;
  align-items:baseline;
  gap:8px;
  flex-wrap:wrap;
}
.price-now{
  font-size:17px;
  font-weight:700;
  color:var(--text);
}
.price-now.is-promo{color:var(--promo);}
.price-old{
  font-size:12.5px;
  color:var(--muted);
  text-decoration:line-through;
}

.thumb{
  width:64px;
  height:64px;
  flex:none;
  border-radius:10px;
  object-fit:contain;
  background:var(--surface-muted);
  border:1px solid var(--border);
}

.promo-wrap{
  border-top:1px solid var(--border);
  padding-top:8px;
}
.promo-btn{
  width:100%;
  background:transparent;
  color:var(--accent);
  min-height:30px;
  padding:2px 0;
  font-size:12.5px;
  font-weight:600;
  justify-content:space-between;
}
.promo-btn:hover{background:transparent;color:var(--accent-hover);}
.promo-list{
  display:none;
  margin-top:6px;
  padding:8px 10px;
  border-radius:10px;
  background:var(--accent-soft);
  font-size:12.5px;
  color:var(--text);
}
.promo-list.show{display:block;}
.promo-item + .promo-item{margin-top:6px;padding-top:6px;border-top:1px dashed var(--border-strong);}
.promo-period{display:block;font-size:11.5px;color:var(--muted);margin-top:2px;}

.empty{text-align:center;color:var(--muted);padding:48px 12px;}
.error{
  background:var(--danger-bg);
  color:var(--danger);
  border:1px solid var(--border-strong);
  border-radius:12px;
  padding:12px 14px;
  font-size:14px;
}

nav.pager{
  display:flex;
  justify-content:center;
  align-items:center;
  gap:8px;
  margin-top:22px;
  flex-wrap:wrap;
}
nav.pager a,nav.pager span{
  min-height:40px;
  padding:0 14px;
  border-radius:10px;
  border:1px solid var(--border);
  background:var(--surface);
  color:var(--text);
  text-decoration:none;
  display:inline-flex;
  align-items:center;
  font-size:13.5px;
  font-weight:500;
}
nav.pager a:hover{border-color:var(--accent);color:var(--accent);}
nav.pager .off{opacity:.4;pointer-events:none;}
nav.pager .page-info{border:0;background:transparent;color:var(--muted);}

#scanner-container{
  display:none;
  position:fixed;
  inset:0;
  z-index:9999;
  background:var(--overlay-bg);
  justify-content:center;
  align-items:center;
  flex-direction:column;
  padding:16px;
}
#reader{
  width:100%;
  max-width:400px;
  border-radius:14px;
  overflow:hidden;
  background:var(--surface);
  border:1px solid var(--border-strong);
}
.scanner-close{
  margin-top:14px;
  background:var(--danger);
  padding:0 20px;
}
</style>
</head>
<body>
<div class="wrap">
  <div class="topbar">
    <form class="search" id="searchForm" method="get" action="">
      <svg class="search-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
      <input type="search" id="searchInput" name="q" value="<?= e($q) ?>" placeholder="Cari PLU, Barcode, atau Nama Produk..." autofocus autocomplete="off">
      <button type="button" id="btnScan" title="Scan Barcode" aria-label="Scan Barcode">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
      </button>
    </form>
  </div>

  <?php if ($q === ''): ?>
    <p class="hint">Ketik kata kunci atau tekan ikon kamera untuk scan barcode.</p>
  <?php elseif ($error): ?>
    <div class="error"><?= e($error) ?></div>
  <?php elseif ($total === 0): ?>
    <div class="empty">Tidak ada produk yang cocok dengan “<?= e($q) ?>”.</div>
  <?php else: ?>
    <div class="meta-bar">
      <span><?= $total ?> produk ditemukan</span>
      <span>Hal <?= $page ?>-<?= $totalPages ?></span>
    </div>

    <div class="grid">
      <?php foreach ($tampil as $r): ?>
        <?php
          $plu         = $r['plu'] ?? '';
          $hargaNormal = (float)($r['harga_normal'] ?? 0);
          $hargaPromo  = isset($r['harga_promo']) ? (float)$r['harga_promo'] : $hargaNormal;
          $adaPromo    = ($hargaPromo > 0 && $hargaPromo != $hargaNormal);
          $dp          = $r['detail_promosi'] ?? [];
        ?>
        <article class="card">
          <div class="card-top">
            <span class="plu"> <?= e($plu) ?></span>
            <?php if ($adaPromo): ?>
              <span class="badge-promo">Promo</span>
            <?php endif; ?>
          </div>

          <div class="card-main">
            <div class="card-info">
              <h2 class="desk"><?= e($r['deskripsi'] ?? '') ?></h2>
              <div class="price-row">
                <span class="price-now <?= $adaPromo ? 'is-promo' : '' ?>">
                  Rp <?= rp($adaPromo ? $hargaPromo : $hargaNormal) ?>
                </span>
                <?php if ($adaPromo): ?>
                  <span class="price-old">Rp <?= rp($hargaNormal) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($plu)): ?>
              <img src="https://cdn-klik.klikindomaret.com/klik-catalog/product/<?= e($plu) ?>_1.jpg"
                   alt="<?= e($r['deskripsi'] ?? '') ?>"
                   class="thumb"
                   referrerpolicy="no-referrer"
                   onerror="this.style.display='none'">
            <?php endif; ?>
          </div>

          <?php if (!empty($dp)): ?>
            <div class="promo-wrap">
              <button type="button" class="promo-btn" onclick="togglePromo(this)">
                <span>Detail promosi (<?= count($dp) ?>)</span>
                <span>▾</span>
              </button>
              <div class="promo-list">
                <?php foreach ($dp as $p): ?>
                  <div class="promo-item">
                    <?= e($p['mekanisme'] ?? '') ?>
                    <?php if (!empty($p['tanggal_awal']) && !empty($p['tanggal_akhir'])): ?>
                      <span class="promo-period"><?= e($p['tanggal_awal']) ?> s.d. <?= e($p['tanggal_akhir']) ?></span>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="pager" aria-label="Navigasi halaman">
        <?php if ($page > 1): ?>
          <a href="<?= e(url(['page' => $page - 1])) ?>">Prev</a>
        <?php else: ?>
          <span class="off">Prev</span>
        <?php endif; ?>

        <span class="page-info"> <?= $page ?> - <?= $totalPages ?></span>

        <?php if ($page < $totalPages): ?>
          <a href="<?= e(url(['page' => $page + 1])) ?>">Next</a>
        <?php else: ?>
          <span class="off">Next</span>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div id="scanner-container">
  <div id="reader"></div>
  <button type="button" class="scanner-close" id="btnCloseScanner">Tutup Kamera</button>
</div>

<script>
function togglePromo(btn) {
  const list = btn.nextElementSibling;
  const open = list.classList.toggle('show');
  btn.lastElementChild.textContent = open ? '▴' : '▾';
}

window.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.getElementById('searchInput');
  if (searchInput && searchInput.value !== '') {
    setTimeout(() => { searchInput.value = ''; }, 200);
  }
});

const btnScan = document.getElementById('btnScan');
const scannerContainer = document.getElementById('scanner-container');
const btnCloseScanner = document.getElementById('btnCloseScanner');
let html5QrCode = null;

function getResponsiveQrBox(viewfinderWidth, viewfinderHeight) {
  const minEdge = Math.min(viewfinderWidth, viewfinderHeight);
  const width = Math.max(180, Math.min(320, Math.floor(minEdge * 0.85)));
  const height = Math.max(110, Math.min(180, Math.floor(width * 0.56)));
  return { width, height };
}

btnScan.addEventListener('click', () => {
  scannerContainer.style.display = 'flex';
  html5QrCode = new Html5Qrcode('reader');

  html5QrCode.start(
    { facingMode: 'environment' },
    { fps: 10, qrbox: getResponsiveQrBox },
    (decodedText) => {
      html5QrCode.stop().then(() => {
        scannerContainer.style.display = 'none';
        document.getElementById('searchInput').value = decodedText;
        document.getElementById('searchForm').submit();
      }).catch(err => console.error('Gagal menghentikan scanner', err));
    },
    () => {}
  ).catch(err => {
    console.error('Gagal memulai kamera:', err);
    alert('Gagal mengaktifkan kamera. Pastikan izin kamera diberikan.');
    scannerContainer.style.display = 'none';
  });
});

btnCloseScanner.addEventListener('click', () => {
  if (html5QrCode) {
    html5QrCode.stop().finally(() => { scannerContainer.style.display = 'none'; });
  } else {
    scannerContainer.style.display = 'none';
  }
});
</script>
</body>
</html>