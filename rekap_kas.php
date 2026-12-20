<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rekap Kas POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            --overlay-bg: rgba(41, 38, 27, 0.48);
            --shadow: 0 2px 8px rgba(41, 38, 27, 0.05), 0 8px 24px rgba(41, 38, 27, 0.04);
            --nav-height: 54px;
            --success-bg: #edf6f0;
            --success-text: #256d45;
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
                --item-bg: #2a2a28;
                --item-hover: #353532;
                --overlay-bg: rgba(0, 0, 0, 0.65);
                --shadow: 0 2px 8px rgba(0, 0, 0, 0.2), 0 8px 24px rgba(0, 0, 0, 0.2);
                --success-bg: #1e3326;
                --success-text: #7fd4a3;
            }
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            padding: 14px 14px calc(var(--nav-height) + 20px) 14px;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px;
            box-shadow: var(--shadow);
            max-width: 860px;
            margin: 0 auto;
        }

        .tab-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
        }

        .tab-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-main);
        }

        .tab-header p {
            font-size: 12px;
            color: var(--text-sub);
            margin-top: 2px;
        }

        /* Tab Content */
        .tab-content {
            display: none;
            animation: fadeIn 0.2s ease-out;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Upload Grid di Tab 1 */
        .upload-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .upload-box {
            display: flex;
            flex-direction: column;
            gap: 8px;
            background: var(--bg-color);
            padding: 14px;
            border-radius: 12px;
            border: 1px dashed var(--border-strong);
        }

        .upload-box label {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .upload-box input[type="file"] {
            font-family: inherit;
            font-size: 12.5px;
            width: 100%;
            color: var(--text-sub);
        }

        .upload-box input[type="file"]::file-selector-button {
            background-color: var(--accent);
            color: #ffffff;
            border: none;
            padding: 7px 12px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-right: 10px;
            transition: background 0.18s ease;
        }

        .upload-box input[type="file"]::file-selector-button:hover {
            background-color: var(--accent-hover);
        }

        .upload-status {
            font-size: 12px;
            color: var(--text-sub);
            padding: 8px 10px;
            border-radius: 8px;
            background: var(--card-bg);
            border: 1px solid var(--border);
        }

        .upload-status.loaded {
            background: var(--success-bg);
            color: var(--success-text);
            border-color: transparent;
            font-weight: 600;
        }

        /* Controls / Filter Shift */
        .controls {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
            background: var(--bg-color);
            padding: 9px 14px;
            border-radius: 10px;
            border: 1px solid var(--border);
        }

        .controls label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
        }

        .controls select {
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-strong);
            font-family: inherit;
            font-size: 13px;
            background: var(--card-bg);
            font-weight: 600;
            color: var(--accent);
            min-width: 125px;
            cursor: pointer;
        }

        .controls select:focus {
            outline: none;
            border-color: var(--accent);
        }

        /* Table Responsive */
        .table-wrapper {
            max-height: 190px;
            overflow: auto;
            border: 1px solid var(--border);
            border-radius: 10px;
            -webkit-overflow-scrolling: touch;
            background: var(--card-bg);
        }

        table {
            border-collapse: collapse;
            width: 100%;
            min-width: 560px;
        }

        thead th {
            position: sticky;
            top: 0;
            background-color: var(--sidebar-bg);
            color: var(--text-main);
            border-bottom: 1px solid var(--border-strong);
            z-index: 10;
            font-size: 11px;
            font-weight: 700;
            padding: 10px 8px;
            white-space: nowrap;
            letter-spacing: 0.3px;
        }

        th, td {
            padding: 9px 8px;
            text-align: center;
            border-bottom: 1px solid var(--border);
            font-size: 12.5px;
            white-space: nowrap;
        }

        tbody tr:nth-child(even) {
            background-color: var(--bg-color);
        }

        tbody tr:hover {
            background-color: var(--item-hover);
        }

        .empty-state {
            text-align: center;
            padding: 28px 14px;
            color: var(--text-sub);
            font-size: 13px;
        }

        .btn-detail {
            background-color: var(--accent-soft);
            color: var(--accent);
            border: 1px solid var(--accent);
            padding: 4px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 600;
            transition: all 0.18s ease;
        }

        .btn-detail:hover {
            background-color: var(--accent);
            color: #ffffff;
        }

        /* Calculation Panel */
        .calculation-panel {
            margin-top: 16px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        .input-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .calc-input-group {
            display: flex;
            flex-direction: column;
        }

        .calc-input-group label {
            font-size: 11.5px;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--text-sub);
        }

        .calc-input-group input {
            padding: 9px 11px;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            background: var(--bg-color);
            color: var(--text-main);
            font-family: inherit;
            text-align: right;
            font-size: 13px;
            font-weight: 600;
            width: 100%;
            transition: border-color 0.18s ease;
        }

        .calc-input-group input:focus {
            outline: none;
            border-color: var(--accent);
            background: var(--card-bg);
        }

        .summary-box {
            background: var(--accent-soft);
            padding: 14px 20px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--accent);
        }

        .summary-box span {
            font-size: 11px;
            font-weight: 700;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-box h3 {
            margin-top: 4px;
            color: var(--text-main);
            font-size: 24px;
            font-weight: 700;
        }

        /* Bottom Navigation Bar */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: var(--nav-height);
            background: var(--sidebar-bg);
            display: flex;
            border-top: 1px solid var(--border);
            z-index: 90;
        }

        .nav-item {
            flex: 1;
            border: none;
            background: transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            color: var(--text-sub);
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            transition: all 0.18s ease;
            padding: 4px;
        }

        .nav-item svg {
            width: 19px;
            height: 19px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .nav-item.active {
            color: var(--accent);
            background-color: var(--accent-soft);
            font-weight: 700;
        }

        .nav-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 22%;
            right: 22%;
            height: 3px;
            background: var(--accent);
            border-radius: 0 0 4px 4px;
        }

        /* Modal Detail Item */
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            inset: 0;
            background: var(--overlay-bg);
            padding: 16px;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border);
            padding: 18px;
            width: 100%;
            max-width: 420px;
            border-radius: 14px;
            position: relative;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        .modal-header h4 {
            font-size: 15px;
            font-weight: 700;
            color: var(--accent);
        }

        .close {
            cursor: pointer;
            font-size: 22px;
            line-height: 1;
            color: var(--text-sub);
            padding: 2px 6px;
            border-radius: 6px;
        }

        .close:hover {
            background: var(--item-hover);
            color: var(--text-main);
        }

        .modal-section-label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        .sub-table {
            width: 100%;
            min-width: unset;
            border-collapse: collapse;
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
        }

        .sub-table th {
            background: var(--sidebar-bg);
            color: var(--text-main);
            font-size: 11px;
            padding: 7px 10px;
            border-bottom: 1px solid var(--border-strong);
        }

        .sub-table td {
            font-size: 12.5px;
            padding: 7px 10px;
            text-align: center;
        }

        /* Mobile Breakpoint */
        @media (max-width: 600px) {
            body {
                padding: 10px 10px calc(var(--nav-height) + 16px) 10px;
            }
            .container {
                padding: 14px;
            }
            .upload-grid {
                grid-template-columns: 1fr;
            }
            .input-row {
                grid-template-columns: 1fr;
            }
            .calc-input-group {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
            }
            .calc-input-group label {
                margin-bottom: 0;
                flex: 1;
                font-size: 12px;
            }
            .calc-input-group input {
                width: 54%;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- TAB 1: UNGGAH DATA KAS -->
    <div id="tab-unggah" class="tab-content active">
        <div class="tab-header">
            <div>
                <h2>Unggah Data Kas</h2>
            </div>
        </div>

        <div class="upload-grid">
            <div class="upload-box">
                <label for="logFile-induk">Unggah File Data Kas Induk</label>
                <input type="file" id="logFile-induk" accept=".txt,.log" onchange="handleLogUpload(event, 'induk')">
                <div id="status-induk" class="upload-status">Belum ada file Kas Induk diunggah</div>
            </div>

            <div class="upload-box">
                <label for="logFile-anak">Unggah File Data Kas Anak</label>
                <input type="file" id="logFile-anak" accept=".txt,.log" onchange="handleLogUpload(event, 'anak')">
                <div id="status-anak" class="upload-status">Belum ada file Kas Anak diunggah</div>
            </div>
        </div>
    </div>

    <!-- TAB 2: REKAP KAS INDUK -->
    <div id="tab-induk" class="tab-content">
        <div class="tab-header">
            <div>
                <h2>Rekap Kas Induk</h2>
                <p id="meta-induk">Belum ada data log Kas Induk</p>
            </div>
        </div>

        <div class="controls">
            <label for="shiftFilter-induk">Pilih Shift :</label>
            <select id="shiftFilter-induk" onchange="renderTable('induk', this.value)">
                <option value="all">Semua</option>
            </select>
        </div>

        <div class="table-wrapper">
            <table id="mainTable-induk">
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
                    <tr><td colspan="7" class="empty-state">Silakan unggah file Log Kas Induk di tab Unggah Data Kas</td></tr>
                </tbody>
            </table>
        </div>

        <div class="calculation-panel">
            <div class="input-row">
                <div class="calc-input-group">
                    <label>Setoran Sales</label>
                    <input type="text" id="inSetoran-induk" placeholder="Rp 0" inputmode="numeric" oninput="formatCurrency(this, 'induk')">
                </div>
                <div class="calc-input-group">
                    <label>Cashout F2 / Debit</label>
                    <input type="text" id="inCashout-induk" placeholder="Rp 0" inputmode="numeric" oninput="formatCurrency(this, 'induk')">
                </div>
                <div class="calc-input-group">
                    <label>BA Suspect PLN / Pulsa</label>
                    <input type="text" id="inSuspect-induk" placeholder="Rp 0" inputmode="numeric" oninput="formatCurrency(this, 'induk')">
                </div>
            </div>

            <div class="summary-box">
                <span>Total Input Aktual Kas</span>
                <h3 id="netCashDisplay-induk">Rp 0</h3>
            </div>
        </div>
    </div>

    <!-- TAB 3: REKAP KAS ANAK -->
    <div id="tab-anak" class="tab-content">
        <div class="tab-header">
            <div>
                <h2>Rekap Kas Anak</h2>
                <p id="meta-anak">Belum ada data log Kas Anak</p>
            </div>
        </div>

        <div class="controls">
            <label for="shiftFilter-anak">Pilih Shift :</label>
            <select id="shiftFilter-anak" onchange="renderTable('anak', this.value)">
                <option value="all">Semua</option>
            </select>
        </div>

        <div class="table-wrapper">
            <table id="mainTable-anak">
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
                    <tr><td colspan="7" class="empty-state">Silakan unggah file Log Kas Anak di tab Unggah Data Kas</td></tr>
                </tbody>
            </table>
        </div>

        <div class="calculation-panel">
            <div class="input-row">
                <div class="calc-input-group">
                    <label>Setoran Sales</label>
                    <input type="text" id="inSetoran-anak" placeholder="Rp 0" inputmode="numeric" oninput="formatCurrency(this, 'anak')">
                </div>
                <div class="calc-input-group">
                    <label>Cashout F2 / Debit</label>
                    <input type="text" id="inCashout-anak" placeholder="Rp 0" inputmode="numeric" oninput="formatCurrency(this, 'anak')">
                </div>
                <div class="calc-input-group">
                    <label>BA Suspect PLN / Pulsa</label>
                    <input type="text" id="inSuspect-anak" placeholder="Rp 0" inputmode="numeric" oninput="formatCurrency(this, 'anak')">
                </div>
            </div>

            <div class="summary-box">
                <span>Total Input Aktual Kas</span>
                <h3 id="netCashDisplay-anak">Rp 0</h3>
            </div>
        </div>
    </div>
</div>

<!-- BOTTOM NAVIGATION (3 TAB) -->
<nav class="bottom-nav">
    <button type="button" class="nav-item active" data-tab="unggah" onclick="switchTab('unggah', this)">
        <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <span>Unggah Data Kas</span>
    </button>
    <button type="button" class="nav-item" data-tab="induk" onclick="switchTab('induk', this)">
        <svg viewBox="0 0 24 24"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
        <span>Rekap Kas Induk</span>
    </button>
    <button type="button" class="nav-item" data-tab="anak" onclick="switchTab('anak', this)">
        <svg viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/></svg>
        <span>Rekap Kas Anak</span>
    </button>
</nav>

<!-- MODAL DETAIL ITEM -->
<div id="itemModal" class="modal" onclick="if(event.target === this) closeModal()">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="modalTitle">DETAIL ITEM</h4>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div id="modalBody"></div>
    </div>
</div>

<script>
    const state = {
        induk: { allData: [], rawNetCash: 0, fileName: '' },
        anak: { allData: [], rawNetCash: 0, fileName: '' }
    };

    const formatIDR = (val) => "Rp " + Math.round(val || 0).toLocaleString('id-ID');

    function switchTab(tabName, btnElement) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));

        document.getElementById(`tab-${tabName}`).classList.add('active');
        if (btnElement) btnElement.classList.add('active');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function handleLogUpload(event, type) {
        const file = event.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(e) {
            state[type].fileName = file.name;
            parseLog(e.target.result, type);
            updateShiftDropdown(type);
            renderTable(type, 'all');
            updateUploadStatus(type);
        };
        reader.readAsText(file);
    }

    function updateUploadStatus(type) {
        const count = state[type].allData.length;
        const labelType = type === 'induk' ? 'Kas Induk' : 'Kas Anak';
        const statusEl = document.getElementById(`status-${type}`);
        const metaEl = document.getElementById(`meta-${type}`);

        if (state[type].fileName) {
            statusEl.textContent = `${state[type].fileName} (${count} transaksi)`;
            statusEl.classList.add('loaded');
            metaEl.textContent = `File: ${state[type].fileName} • ${count} transaksi`;
        } else {
            statusEl.textContent = `Belum ada file ${labelType} diunggah`;
            statusEl.classList.remove('loaded');
            metaEl.textContent = `Belum ada data log ${labelType}`;
        }
    }

    function parseLog(text, type) {
        state[type].allData = [];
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
                while ((m = rEx.exec(block)) !== null) regs.push({ p: m[1], q: m[2] });
                while ((m = hEx.exec(block)) !== null) hads.push({ p: m[1], q: m[2] });

                state[type].allData.push({
                    time: time ? time[1] : '-',
                    shift: shift[1],
                    strukFull: doc[1],
                    strukShort: doc[1].slice(-4),
                    total: parseInt(total[1]),
                    tunai: parseInt(tunai[1]),
                    kembali: parseInt(kembali[1]),
                    regs, hads
                });
            }
        });
    }

    function renderTable(type, filter) {
        const tbody = document.querySelector(`#mainTable-${type} tbody`);
        tbody.innerHTML = '';
        let tT = 0, tK = 0;
        const dataList = state[type].allData;
        const filtered = filter === 'all' ? dataList : dataList.filter(d => d.shift === filter);

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="empty-state">Tidak ada data transaksi ditemukan</td></tr>`;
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
                        <td><button type="button" class="btn-detail" onclick="showPop('${type}', ${idx}, '${filter}')">Lihat Item</button></td>
                    </tr>`;
            });
        }

        state[type].rawNetCash = tT - tK;
        calculateFinal(type);
    }

    function formatCurrency(input, type) {
        let value = input.value.replace(/[^0-9]/g, "");
        input.value = value ? "Rp " + parseInt(value).toLocaleString('id-ID') : "";
        calculateFinal(type);
    }

    function calculateFinal(type) {
        const getVal = (id) => parseInt(document.getElementById(`${id}-${type}`).value.replace(/[^0-9]/g, "") || 0);
        const finalNet = state[type].rawNetCash - getVal('inSetoran') - getVal('inCashout') - getVal('inSuspect');
        document.getElementById(`netCashDisplay-${type}`).innerText = formatIDR(finalNet);
    }

    function updateShiftDropdown(type) {
        const select = document.getElementById(`shiftFilter-${type}`);
        const shifts = [...new Set(state[type].allData.map(d => d.shift))].sort();
        select.innerHTML = '<option value="all">Semua</option>';
        shifts.forEach(s => select.innerHTML += `<option value="${s}">Shift ${s}</option>`);
    }

    function showPop(type, index, filter) {
        const dataList = state[type].allData;
        const filtered = filter === 'all' ? dataList : dataList.filter(d => d.shift === filter);
        const data = filtered[index];

        document.getElementById('modalTitle').innerText = "Struk : " + data.strukFull;

        let h = '<span class="modal-section-label">Reguler :</span><table class="sub-table"><tr><th>PLU</th><th>QTY</th></tr>';
        h += data.regs.map(i => `<tr><td>${i.p}</td><td>${i.q}</td></tr>`).join('') || '<tr><td colspan="2">-</td></tr>';
        h += '</table><br><span class="modal-section-label">Hadiah :</span><table class="sub-table"><tr><th>PLU</th><th>QTY</th></tr>';
        h += data.hads.map(i => `<tr><td>${i.p}</td><td>${i.q}</td></tr>`).join('') || '<tr><td colspan="2">-</td></tr>';

        document.getElementById('modalBody').innerHTML = h + '</table>';
        document.getElementById('itemModal').classList.add('show');
    }

    function closeModal() {
        document.getElementById('itemModal').classList.remove('show');
    }
</script>
</body>
</html>