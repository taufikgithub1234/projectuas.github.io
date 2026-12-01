<?php
session_start();

// Inisialisasi data sesi jika belum ada
if (!isset($_SESSION['keuangan'])) {
    $_SESSION['keuangan'] = [
        'saldo_awal'  => 0,
        'pengeluaran' => []
    ];
}

$data = &$_SESSION['keuangan'];

// Tangani aksi POST (Simpan Saldo, Tambah Pengeluaran, Hapus Item, Reset)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan_saldo') {
        $saldoBaru = filter_input(INPUT_POST, 'saldo_awal', FILTER_VALIDATE_FLOAT);
        if ($saldoBaru !== false && $saldoBaru >= 0) {
            $data['saldo_awal'] = $saldoBaru;
        }
    } elseif ($aksi === 'tambah_pengeluaran') {
        $nama    = trim($_POST['nama_pengeluaran'] ?? '');
        $nominal = filter_input(INPUT_POST, 'nominal_pengeluaran', FILTER_VALIDATE_FLOAT);
        if ($nama !== '' && $nominal !== false && $nominal > 0) {
            array_unshift($data['pengeluaran'], [
                'id'      => uniqid('exp_', true),
                'nama'    => $nama,
                'nominal' => $nominal,
                'tanggal' => date('d M Y')
            ]);
        }
    } elseif ($aksi === 'hapus_item') {
        $idHapus = $_POST['id'] ?? '';
        $data['pengeluaran'] = array_values(array_filter(
            $data['pengeluaran'],
            fn($item) => $item['id'] !== $idHapus
        ));
    } elseif ($aksi === 'reset_semua') {
        $data['saldo_awal']  = 0;
        $data['pengeluaran'] = [];
    }

    // Redirect PRG (Post/Redirect/Get) agar refresh tidak mengirim ulang form
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Hitung total pengeluaran dan sisa saldo
$totalPengeluaran = array_reduce(
    $data['pengeluaran'],
    fn($carry, $item) => $carry + (float) $item['nominal'],
    0.0
);
$sisaSaldo = (float) $data['saldo_awal'] - $totalPengeluaran;
$isMinus   = $sisaSaldo < 0;

function formatRupiah(float $angka): string {
    $negatif = $angka < 0;
    $nilai   = number_format(abs($angka), 0, ',', '.');
    return ($negatif ? '-Rp ' : 'Rp ') . $nilai;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pencatat Saldo & Pengeluaran — FinanceApp</title>
  <style>
    :root {
      --bg-main: #0F172A;
      --bg-card: #1E293B;
      --bg-input: #273549;
      --border-subtle: #334155;
      --text-main: #F8FAFC;
      --text-muted: #94A3B8;
      --accent-blue: #3B82F6;
      --accent-violet: #8B5CF6;
      --status-safe: #22C55E;
      --status-warn: #F59E0B;
      --status-minus: #EF4444;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: "Inter", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    body {
      background-color: var(--bg-main);
      color: var(--text-main);
      min-height: 100vh;
      padding: 24px 16px 56px;
    }

    .app-wrapper {
      max-width: 1080px;
      margin: 0 auto;
    }

    /* Topbar & Navigasi */
    .topbar {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      background: var(--bg-card);
      border: 1px solid var(--border-subtle);
      border-radius: 16px;
      padding: 14px 20px;
      margin-bottom: 24px;
      box-shadow: 0 10px 28px rgba(2, 6, 23, 0.4);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 700;
      font-size: 1.1rem;
      letter-spacing: -0.01em;
    }

    .brand-dot {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--accent-blue), var(--accent-violet));
    }

    .nav-tabs {
      display: flex;
      gap: 8px;
      background: var(--bg-main);
      padding: 5px;
      border-radius: 12px;
      border: 1px solid var(--border-subtle);
    }

    .nav-tab {
      text-decoration: none;
      color: var(--text-muted);
      font-size: 0.9rem;
      font-weight: 600;
      padding: 8px 14px;
      border-radius: 9px;
      transition: all 0.2s ease;
    }

    .nav-tab:hover {
      color: var(--text-main);
    }

    .nav-tab.active {
      background: var(--accent-blue);
      color: #FFFFFF;
    }

    /* Grid Utama Dua Kolom */
    .main-grid {
      display: grid;
      grid-template-columns: 1fr 1.15fr;
      gap: 20px;
      align-items: start;
    }

    @media (max-width: 860px) {
      .main-grid {
        grid-template-columns: 1fr;
      }
    }

    .col-stack {
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    .card {
      background: var(--bg-card);
      border: 1px solid var(--border-subtle);
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 12px 30px rgba(2, 6, 23, 0.35);
    }

    .card.minus-glow {
      border-color: rgba(239, 68, 68, 0.7);
      box-shadow: 0 0 0 1px rgba(239, 68, 68, 0.25), 0 14px 32px rgba(239, 68, 68, 0.16);
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 14px;
    }

    .card-title {
      font-size: 1.05rem;
      font-weight: 700;
    }

    .step-tag {
      font-size: 0.78rem;
      color: var(--text-muted);
      background: var(--bg-input);
      border: 1px solid var(--border-subtle);
      padding: 4px 10px;
      border-radius: 999px;
    }

    /* Form Controls */
    .form-group {
      margin-bottom: 14px;
    }

    label {
      display: block;
      font-size: 0.85rem;
      color: var(--text-muted);
      margin-bottom: 6px;
    }

    input[type="text"],
    input[type="number"] {
      width: 100%;
      background: var(--bg-input);
      color: var(--text-main);
      border: 1px solid var(--border-subtle);
      border-radius: 12px;
      padding: 11px 14px;
      font-size: 0.95rem;
      font-variant-numeric: tabular-nums;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    input:focus {
      outline: none;
      border-color: var(--accent-blue);
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
    }

    .btn {
      border: none;
      border-radius: 12px;
      padding: 11px 16px;
      font-size: 0.92rem;
      font-weight: 600;
      cursor: pointer;
      transition: transform 0.12s ease, opacity 0.15s ease;
    }

    .btn:active {
      transform: scale(0.99);
    }

    .btn:hover {
      opacity: 0.92;
    }

    .btn-blue {
      background: var(--accent-blue);
      color: #FFFFFF;
      width: 100%;
    }

    .btn-violet {
      background: linear-gradient(135deg, var(--accent-violet), #7C3AED);
      color: #FFFFFF;
      width: 100%;
    }

    .btn-reset {
      background: transparent;
      color: var(--text-muted);
      border: 1px solid var(--border-subtle);
      padding: 7px 12px;
      font-size: 0.82rem;
      border-radius: 10px;
    }

    .btn-reset:hover {
      color: var(--text-main);
      border-color: var(--text-muted);
    }

    /* Kartu Sisa Saldo */
    .badge-status {
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      padding: 5px 10px;
      border-radius: 999px;
      text-transform: uppercase;
    }

    .badge-minus {
      background: rgba(239, 68, 68, 0.18);
      color: #FCA5A5;
      border: 1px solid rgba(239, 68, 68, 0.5);
    }

    .badge-aman {
      background: rgba(34, 197, 94, 0.15);
      color: #86EFAC;
      border: 1px solid rgba(34, 197, 94, 0.4);
    }

    .saldo-utama {
      font-size: 2rem;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
      margin: 6px 0 14px;
    }

    .text-aman {
      color: var(--status-safe);
    }

    .text-minus {
      color: var(--status-minus);
    }

    .mini-stats {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      padding-top: 12px;
      border-top: 1px solid var(--border-subtle);
    }

    .mini-box {
      background: var(--bg-input);
      border-radius: 12px;
      padding: 10px 12px;
    }

    .mini-label {
      font-size: 0.78rem;
      color: var(--text-muted);
      margin-bottom: 4px;
    }

    .mini-val {
      font-size: 0.98rem;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
    }

    .val-awal { color: var(--accent-blue); }
    .val-keluar { color: var(--status-warn); }

    .alert-minus {
      margin-top: 14px;
      background: rgba(239, 68, 68, 0.14);
      border: 1px solid rgba(239, 68, 68, 0.45);
      color: #FCA5A5;
      padding: 10px 12px;
      border-radius: 12px;
      font-size: 0.86rem;
      line-height: 1.45;
    }

    /* Daftar Pengeluaran */
    .expense-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .expense-item {
      background: var(--bg-input);
      border: 1px solid var(--border-subtle);
      border-radius: 12px;
      padding: 12px 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      box-shadow: 0 4px 12px rgba(2, 6, 23, 0.22);
    }

    .expense-name {
      font-weight: 600;
      font-size: 0.95rem;
      margin-bottom: 3px;
    }

    .expense-date {
      font-size: 0.78rem;
      color: var(--text-muted);
    }

    .expense-right {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-shrink: 0;
    }

    .expense-amount {
      font-weight: 700;
      font-size: 0.95rem;
      color: #FDA4AF;
      font-variant-numeric: tabular-nums;
    }

    .btn-delete {
      background: rgba(239, 68, 68, 0.16);
      color: #FCA5A5;
      border: 1px solid rgba(239, 68, 68, 0.35);
      border-radius: 9px;
      padding: 6px 10px;
      font-size: 0.8rem;
      font-weight: 600;
      cursor: pointer;
    }

    .btn-delete:hover {
      background: rgba(239, 68, 68, 0.28);
    }

    .empty-state {
      text-align: center;
      color: var(--text-muted);
      font-size: 0.9rem;
      padding: 24px 12px;
      background: var(--bg-input);
      border: 1px dashed var(--border-subtle);
      border-radius: 12px;
    }
  </style>
</head>
<body>
  <div class="app-wrapper">
    <!-- Topbar & Navigasi -->
    <header class="topbar">
      <div class="brand">
        <span class="brand-dot"></span>
        <span>FinanceApp</span>
      </div>

      <nav class="nav-tabs" aria-label="Navigasi Halaman">
        <a href="index.php" class="nav-tab active">Pencatat</a>
        <a href="ringkasan_bulan.php" class="nav-tab">Ringkasan Bulan Ini</a>
      </nav>
    </header>

    <main class="main-grid">
      <!-- Kolom Kiri: Form Saldo Awal & Tambah Pengeluaran -->
      <div class="col-stack">
        <section class="card">
          <div class="card-header">
            <h2 class="card-title">Saldo Awal</h2>
            <span class="step-tag">Langkah 1</span>
          </div>
          <form method="POST" action="">
            <input type="hidden" name="aksi" value="simpan_saldo" />
            <div class="form-group">
              <label for="saldo_awal">Nominal Saldo Awal (Rp)</label>
              <input
                type="number"
                id="saldo_awal"
                name="saldo_awal"
                min="0"
                step="any"
                placeholder="Contoh: 5000000"
                value="<?= htmlspecialchars((string) $data['saldo_awal']) ?>"
                required
              />
            </div>
            <button type="submit" class="btn btn-blue">Simpan Saldo</button>
          </form>
        </section>

        <section class="card">
          <div class="card-header">
            <h2 class="card-title">Tambah Pengeluaran</h2>
            <span class="step-tag">Langkah 2</span>
          </div>
          <form method="POST" action="">
            <input type="hidden" name="aksi" value="tambah_pengeluaran" />
            <div class="form-group">
              <label for="nama_pengeluaran">Keperluan / Nama Pengeluaran</label>
              <input
                type="text"
                id="nama_pengeluaran"
                name="nama_pengeluaran"
                placeholder="Contoh: Makan siang, Transportasi"
                required
              />
            </div>
            <div class="form-group">
              <label for="nominal_pengeluaran">Nominal Pengeluaran (Rp)</label>
              <input
                type="number"
                id="nominal_pengeluaran"
                name="nominal_pengeluaran"
                min="1"
                step="any"
                placeholder="Contoh: 35000"
                required
              />
            </div>
            <button type="submit" class="btn btn-violet">Tambah Pengeluaran</button>
          </form>
        </section>
      </div>

      <!-- Kolom Kanan: Sisa Saldo & Daftar Pengeluaran -->
      <div class="col-stack">
        <section class="card <?= $isMinus ? 'minus-glow' : '' ?>">
          <div class="card-header">
            <h2 class="card-title">Sisa Saldo</h2>
            <span class="badge-status <?= $isMinus ? 'badge-minus' : 'badge-aman' ?>">
              <?= $isMinus ? 'Saldo Minus' : 'Aman' ?>
            </span>
          </div>

          <div class="saldo-utama <?= $isMinus ? 'text-minus' : 'text-aman' ?>">
            <?= htmlspecialchars(formatRupiah($sisaSaldo)) ?>
          </div>

          <div class="mini-stats">
            <div class="mini-box">
              <div class="mini-label">Saldo Awal</div>
              <div class="mini-val val-awal"><?= htmlspecialchars(formatRupiah((float) $data['saldo_awal'])) ?></div>
            </div>
            <div class="mini-box">
              <div class="mini-label">Total Pengeluaran</div>
              <div class="mini-val val-keluar"><?= htmlspecialchars(formatRupiah($totalPengeluaran)) ?></div>
            </div>
          </div>

          <?php if ($isMinus): ?>
            <div class="alert-minus">
              <strong>Peringatan Minus:</strong> Total pengeluaran sudah melebihi saldo awal sebesar
              <strong><?= htmlspecialchars(formatRupiah(abs($sisaSaldo))) ?></strong>.
            </div>
          <?php endif; ?>
        </section>

        <section class="card">
          <div class="card-header">
            <h2 class="card-title">Daftar Pengeluaran</h2>
            <?php if (!empty($data['pengeluaran'])): ?>
              <form method="POST" action="" onsubmit="return confirm('Reset semua saldo dan daftar pengeluaran?');">
                <input type="hidden" name="aksi" value="reset_semua" />
                <button type="submit" class="btn-reset">Reset Semua</button>
              </form>
            <?php endif; ?>
          </div>

          <?php if (empty($data['pengeluaran'])): ?>
            <div class="empty-state">
              Belum ada pengeluaran yang dicatat. Masukkan saldo awal lalu tambahkan pengeluaranmu.
            </div>
          <?php else: ?>
            <ul class="expense-list">
              <?php foreach ($data['pengeluaran'] as $item): ?>
                <li class="expense-item">
                  <div>
                    <div class="expense-name"><?= htmlspecialchars($item['nama']) ?></div>
                    <div class="expense-date"><?= htmlspecialchars($item['tanggal']) ?></div>
                  </div>
                  <div class="expense-right">
                    <span class="expense-amount">-<?= htmlspecialchars(formatRupiah((float) $item['nominal'])) ?></span>
                    <form method="POST" action="">
                      <input type="hidden" name="aksi" value="hapus_item" />
                      <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>" />
                      <button type="submit" class="btn-delete">Hapus</button>
                    </form>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </div>
</body>
</html>