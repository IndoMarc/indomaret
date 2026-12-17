<?php
/**
 * Sistem Login & Registrasi Toko Terpisah
 * - Daftar: Input Kode Toko & Nama Toko -> Beri pesan berhasil lalu arahkan ke tab Masuk
 * - Masuk: Cukup Input Kode Toko
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';

function initStoreDatabaseSchema(?PDO $pdo): bool {
    if (!$pdo) return false;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS toko_akun (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kode_toko VARCHAR(50) NOT NULL UNIQUE,
                nama_toko VARCHAR(150) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        if ($pdo->query("SHOW TABLES LIKE 'sales_target'")->rowCount() > 0) {
            if ($pdo->query("SHOW COLUMNS FROM sales_target LIKE 'kode_toko'")->rowCount() === 0) {
                $pdo->exec("ALTER TABLE sales_target ADD COLUMN kode_toko VARCHAR(50) NOT NULL DEFAULT '' FIRST");
                try {
                    $pdo->exec("ALTER TABLE sales_target DROP PRIMARY KEY, ADD PRIMARY KEY (kode_toko, bulan, tahun)");
                } catch (PDOException $e) {
                    $pdo->exec("ALTER TABLE sales_target ADD UNIQUE KEY uq_toko_bulan_tahun (kode_toko, bulan, tahun)");
                }
            }
        }

        if ($pdo->query("SHOW TABLES LIKE 'sales_daily'")->rowCount() > 0) {
            if ($pdo->query("SHOW COLUMNS FROM sales_daily LIKE 'kode_toko'")->rowCount() === 0) {
                $pdo->exec("ALTER TABLE sales_daily ADD COLUMN kode_toko VARCHAR(50) NOT NULL DEFAULT '' FIRST");
                try {
                    $pdo->exec("ALTER TABLE sales_daily DROP PRIMARY KEY, ADD PRIMARY KEY (kode_toko, bulan, tahun, tgl)");
                } catch (PDOException $e) {
                    $pdo->exec("ALTER TABLE sales_daily ADD UNIQUE KEY uq_toko_bulan_tahun_tgl (kode_toko, bulan, tahun, tgl)");
                }
            }
        }

        if ($pdo->query("SHOW TABLES LIKE 'items'")->rowCount() > 0) {
            if ($pdo->query("SHOW COLUMNS FROM items LIKE 'kode_toko'")->rowCount() === 0) {
                $pdo->exec("ALTER TABLE items ADD COLUMN kode_toko VARCHAR(50) NOT NULL DEFAULT '' AFTER id");
            }
        }

        if ($pdo->query("SHOW TABLES LIKE 'sales_reports'")->rowCount() > 0) {
            if ($pdo->query("SHOW COLUMNS FROM sales_reports LIKE 'kode_toko'")->rowCount() === 0) {
                $pdo->exec("ALTER TABLE sales_reports ADD COLUMN kode_toko VARCHAR(50) NOT NULL DEFAULT '' AFTER id");
            }
        }

        return true;
    } catch (PDOException $e) {
        error_log('Gagal memastikan skema database toko: ' . $e->getMessage());
        return false;
    }
}

function ensureStoreSchemaOnce(): void {
    if (!empty($_SESSION['store_schema_checked'])) {
        return;
    }
    $pdo = getDbConnection();
    if ($pdo && initStoreDatabaseSchema($pdo)) {
        $_SESSION['store_schema_checked'] = true;
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['kode_toko'], $_SESSION['nama_toko'], $_SESSION['cashier_account'], $_SESSION['receipt_data'], $_SESSION['store_schema_checked']);
    $_SESSION['cart'] = [];
    $redirectUrl = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $redirectUrl);
    exit;
}

function requireStoreLogin(string $appTitle = 'Sistem Toko'): void {
    if (isset($_SESSION['kode_toko'], $_SESSION['nama_toko']) && $_SESSION['kode_toko'] !== '') {
        ensureStoreSchemaOnce();
        return;
    }

    $authError = '';
    $authSuccess = '';
    $activeTab = $_POST['form_tab'] ?? 'login';
    $prefillKodeToko = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auth_action'])) {
        ensureStoreSchemaOnce();
        $pdo = getDbConnection();

        if ($_POST['auth_action'] === 'register_store') {
            $kodeToko = strtoupper(trim($_POST['kode_toko'] ?? ''));
            $namaToko = strtoupper(trim($_POST['nama_toko'] ?? ''));

            if ($kodeToko === '' || $namaToko === '') {
                $activeTab = 'register';
                $authError = 'Kode toko dan nama toko wajib diisi.';
            } elseif (!$pdo) {
                $activeTab = 'register';
                $authError = 'Koneksi database gagal atau timeout.';
            } else {
                $cek = $pdo->prepare("SELECT kode_toko FROM toko_akun WHERE kode_toko = ?");
                $cek->execute([$kodeToko]);
                if ($cek->fetch()) {
                    $activeTab = 'login';
                    $prefillKodeToko = $kodeToko;
                    $authError = "Kode toko '{$kodeToko}' sudah terdaftar. Silakan login.";
                } else {
                    $ins = $pdo->prepare("INSERT INTO toko_akun (kode_toko, nama_toko) VALUES (?, ?)");
                    $ins->execute([$kodeToko, $namaToko]);

                    $activeTab = 'login';
                    $prefillKodeToko = $kodeToko;
                    $authSuccess = "Pendaftaran toko {$kodeToko} ({$namaToko}) berhasil! Silakan login.";
                }
            }
        } elseif ($_POST['auth_action'] === 'login_store') {
            $activeTab = 'login';
            $kodeToko = strtoupper(trim($_POST['kode_toko'] ?? ''));
            $prefillKodeToko = $kodeToko;

            if ($kodeToko === '') {
                $authError = 'Masukkan kode toko terlebih dahulu.';
            } elseif (!$pdo) {
                $authError = 'Koneksi database gagal atau timeout.';
            } else {
                $stmt = $pdo->prepare("SELECT kode_toko, nama_toko FROM toko_akun WHERE kode_toko = ?");
                $stmt->execute([$kodeToko]);
                $toko = $stmt->fetch();

                if (!$toko) {
                    $authError = "Kode toko '{$kodeToko}' belum terdaftar. Silakan daftar pada tab Daftar Toko.";
                } else {
                    $_SESSION['kode_toko'] = $toko['kode_toko'];
                    $_SESSION['nama_toko'] = $toko['nama_toko'];
                    header('Location: ' . $_SERVER['REQUEST_URI']);
                    exit;
                }
            }
        }
    }

    $esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - <?= $esc($appTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500;8..60,600&display=swap" rel="stylesheet">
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
            --danger-soft: rgba(217, 78, 69, 0.12);
            --success: #2e8b57;
            --success-soft: rgba(46, 139, 87, 0.12);
            --item-bg: #ffffff;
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
                --danger-soft: rgba(229, 92, 82, 0.16);
                --success: #48bb78;
                --success-soft: rgba(72, 187, 120, 0.15);
                --item-bg: #30302e;
                --shadow: 0 1px 2px rgba(0, 0, 0, 0.2), 0 4px 16px rgba(0, 0, 0, 0.2);
            }
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            -webkit-font-smoothing: antialiased;
        }
        .login-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px 24px;
            width: 100%;
            max-width: 390px;
            box-shadow: var(--shadow);
        }
        .login-title {
            font-family: 'Source Serif 4', Georgia, serif;
            font-size: 22px;
            font-weight: 500;
            text-align: center;
            margin-bottom: 6px;
        }
        .login-sub {
            font-size: 13px;
            color: var(--text-sub);
            text-align: center;
            margin-bottom: 20px;
        }
        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            background: var(--bg-color);
            padding: 4px;
            border-radius: 12px;
            border: 1px solid var(--border);
            margin-bottom: 18px;
        }
        .auth-tab {
            padding: 9px 10px;
            border: none;
            background: transparent;
            color: var(--text-sub);
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .auth-tab.active {
            background: var(--card-bg);
            color: var(--accent);
            font-weight: 600;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .form-group { margin-bottom: 14px; }
        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-sub);
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            padding: 11px 14px;
            font-size: 14px;
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            background: var(--item-bg);
            color: var(--text-main);
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }
        .form-input.upper {
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.8px;
        }
        .auth-error {
            background: var(--danger-soft);
            border: 1px solid var(--danger);
            color: var(--danger);
            font-size: 12px;
            font-weight: 500;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 14px;
            text-align: center;
        }
        .auth-success {
            background: var(--success-soft);
            border: 1px solid var(--success);
            color: var(--success);
            font-size: 12px;
            font-weight: 600;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 14px;
            text-align: center;
        }
        .btn-auth {
            width: 100%;
            background: var(--accent);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            margin-top: 4px;
            box-shadow: var(--shadow);
            transition: background 0.2s ease;
        }
        .btn-auth:hover { background: var(--accent-hover); }
    </style>
</head>
<body>
    <div class="login-card">
        <h1 class="login-title"><?= $esc($appTitle) ?></h1>
        <p class="login-sub">Masuk dengan kode toko atau daftarkan akun baru</p>

        <div class="auth-tabs">
            <button type="button" class="auth-tab <?= $activeTab === 'login' ? 'active' : '' ?>" id="tabLogin" onclick="switchAuthTab('login')">Masuk</button>
            <button type="button" class="auth-tab <?= $activeTab === 'register' ? 'active' : '' ?>" id="tabRegister" onclick="switchAuthTab('register')">Daftar Toko</button>
        </div>

        <?php if ($authSuccess !== ''): ?>
            <div class="auth-success"><?= $esc($authSuccess) ?></div>
        <?php endif; ?>

        <?php if ($authError !== ''): ?>
            <div class="auth-error"><?= $esc($authError) ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="formLogin" style="display: <?= $activeTab === 'login' ? 'block' : 'none' ?>;">
            <input type="hidden" name="auth_action" value="login_store">
            <input type="hidden" name="form_tab" value="login">
            <div class="form-group">
                <label class="form-label" for="loginKodeToko">Input Kode Toko</label>
                <input type="text" id="loginKodeToko" name="kode_toko" class="form-input upper" placeholder="Contoh : TAYI" value="<?= $esc($prefillKodeToko !== '' ? $prefillKodeToko : ($_POST['kode_toko'] ?? '')) ?>" required autofocus>
            </div>
            <button type="submit" class="btn-auth">Login</button>
        </form>

        <form method="POST" action="" id="formRegister" style="display: <?= $activeTab === 'register' ? 'block' : 'none' ?>;">
            <input type="hidden" name="auth_action" value="register_store">
            <input type="hidden" name="form_tab" value="register">
            <div class="form-group">
                <label class="form-label" for="regKodeToko">Input Kode Toko</label>
                <input type="text" id="regKodeToko" name="kode_toko" class="form-input upper" placeholder="Contoh : TAYI" value="<?= $esc($activeTab === 'register' ? ($_POST['kode_toko'] ?? '') : '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="regNamaToko">Input Nama Toko</label>
                <input type="text" id="regNamaToko" name="nama_toko" class="form-input upper" placeholder="Contoh : JENGKOL BARAT" value="<?= $esc($activeTab === 'register' ? ($_POST['nama_toko'] ?? '') : '') ?>" required>
            </div>
            <button type="submit" class="btn-auth">Daftar</button>
        </form>
    </div>

    <script>
        function switchAuthTab(tab) {
            document.getElementById('tabLogin').classList.toggle('active', tab === 'login');
            document.getElementById('tabRegister').classList.toggle('active', tab === 'register');
            document.getElementById('formLogin').style.display = (tab === 'login') ? 'block' : 'none';
            document.getElementById('formRegister').style.display = (tab === 'register') ? 'block' : 'none';
            if (tab === 'login') {
                document.getElementById('loginKodeToko').focus();
            } else {
                document.getElementById('regKodeToko').focus();
            }
        }
    </script>
</body>
</html>
    <?php
    exit;
}