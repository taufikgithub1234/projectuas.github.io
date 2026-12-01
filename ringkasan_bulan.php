<?php
session_start();

// Pastikan struktur sesi tersedia (sinkron dengan index.php)
if (!isset($_SESSION['keuangan'])) {
    $_SESSION['keuangan'] = [
        'saldo_awal'  => 0,
        'pengeluaran' => []
    ];
}

$data = $_SESSION['keuangan'];

// Nama bulan dalam Bahasa Indonesia
$namaBulanId = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Bulan & tahun yang dipilih (default: bulan berjalan saat ini)
$bulanDipilih = isset($_GET['bulan']) ? (int) $_GET['bulan'] : (int) date('n');
$tahunDipilih = isset($_GET['tahun']) ? (int) $_GET['tahun'] : (int) date('Y');

if ($bulanDipilih < 1 || $bulanDipilih > 12) {
    $bulanDipilih = (int) date('n');
}
if ($tahunDipilih < 2000 || $tahunDipilih > 2100) {
    $tahunDipilih = (int) date('Y');
}

// Navigasi bulan sebelumnya & berikutnya
$prevBulan = $bulanDipilih === 1 ? 12 : $bulanDipilih - 1;
$prevTahun = $bulanDipilih === 1 ? $tahunDipilih - 1 : $tahunDipilih;

$nextBulan = $bulanDipilih === 12 ? 1 : $bulanDipilih + 1;
$nextTahun = $bulanDipilih === 12 ? $tahunDipilih + 1 : $tahunDipilih;

$labelPeriode = $namaBulanId[$bulanDipilih] . ' ' . $tahunDipilih;

// Filter pengeluaran sesuai bulan & tahun yang dipilih
// (mendukung format tanggal 'd M Y' dari index.php)
$pengeluaranBulanIni = array_values(array_filter($data['pengeluaran'], function ($item) use ($bulanDipilih, $tahunDipilih) {
    $timestamp = strtotime($item['tanggal'] ?? 'now');
    if ($timestamp === false) {
        return true;
    }
    return ((int) date('n', $timestamp) === $bulanDipilih)
        && ((int) date('Y', $timestamp) === $tahunDipilih);
}));

$saldoBulanIni = (float) $data['saldo_awal'];
$totalKeluarBulanIni = array_reduce(
    $pengeluaranBulanIni,
    fn($carry, $item) => $carry + (float) $item['nominal'],
    0.0
);
$sisaSaldoBulanIni = $saldoBulanIni - $totalKeluarBulanIni;
$isMinus = $sisaSaldoBulanIni < 0;

// Hitung persentase pemakaian saldo
if ($saldoBulanIni > 0) {
    $persenTerpakai = ($totalKeluarBulanIni / $saldoBulanIni) * 100;
} else {
    $persenTerpakai = $totalKeluarBulanIni > 0 ? 100 : 0;
}
$lebarBar = min(100, max(0, $persenTerpakai));

// Urutkan pengeluaran terbesar untuk ringkasan top pengeluaran
$topPengeluaran = $pengeluaranBulanIni;
usort($topPengeluaran, fn($a, $b) => (float) $b['nominal'] <=> (float) $a['nominal']);
$topPengeluaran = array_slice($topPengeluaran, 0, 5);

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
  <title>Ringkasan Bulan Ini — FinanceApp</title>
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

    /* Header Periode & Status */
    .page-header {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      margin-bottom: 20px;
    }

    .page-title {
      font-size: 1.45rem;
      font-weight: 800;
      margin-bottom: 8px;
    }

    .status-pills {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 7px 14px;
      border-radius: 10px;
      font-size: 0.85rem;
      font-weight: 700;
      letter-spacing: 0.03em;
      text-transform: uppercase;
    }

    .pill-minus-active {
      background: var(--status-minus);
      color: #FFFFFF;
      box-shadow: 0 6px 20px rgba(239, 68, 68, 0.35);
    }

    .pill-aman-active {
      background: var(--status-safe);
      color: #052E16;
      box-shadow: 0 6px 20px rgba(34, 197, 94, 0.3);
    }

    .pill-muted {
      background: var(--bg-card);
      color: var(--text-muted);
      border: 1px solid var(--border-subtle);
      opacity: 0.55;
    }

    .month-nav {
      display: flex;
      align-items: center;
      gap: 8px;
      background: var(--bg-card);
      border: 1px solid var(--border-subtle);
      border-radius: 12px;
      padding: 6px 10px;
    }

    .month-label {
      font-weight: 600;
      font-size: 0.92rem;
      padding: 0 8px;
    }

    .month-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      background: var(--bg-input);
      color: var(--text-main);
      text-decoration: none;
      font-weight: 700;
      border: 1px solid var(--border-subtle);
      transition: background 0.15s ease;
    }

    .month-btn:hover {
      background: var(--accent-blue);
      border-color: var(--accent-blue);
    }

    /* 3 Kartu Ringkasan Utama */
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 18px;
      margin-bottom: 20px;
    }

    @media (max-width: 820px) {
      .summary-grid {
        grid-template-columns: 1fr;
      }
    }

    .card {
      background: var(--bg-card);
      border: 1px solid var(--border-subtle);
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 12px 30px rgba(2, 6, 23, 0.35);
    }

    .card.card-minus {
      background: linear-gradient(180deg, rgba(239, 68, 68, 0.14), rgba(30, 41, 59, 0.95));
      border-color: rgba(239, 68, 68, 0.7);
      box-shadow: 0 0 0 1px rgba(239, 68, 68, 0.2), 0 14px 32px rgba(239, 68, 68, 0.15);
    }

    .card.card-safe {
      border-color: rgba(34, 197, 94, 0.45);
    }

    .stat-label {
      font-size: 0.86rem;
      color: var(--text-muted);
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      display: inline-block;
    }

    .dot-blue { background: var(--accent-blue); }
    .dot-violet { background: var(--accent-violet); }
    .dot-safe { background: var(--status-safe); }
    .dot-minus { background: var(--status-minus); }

    .stat-value {
      font-size: 1.65rem;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
      letter-spacing: -0.02em;
    }

    .text-blue { color: var(--accent-blue); }
    .text-warn { color: var(--status-warn); }
    .text-safe { color: var(--status-safe); }
    .text-minus { color: var(--status-minus); }

    .stat-caption {
      margin-top: 8px;
      font-size: 0.8rem;
      color: var(--text-muted);
    }

    /* Bagian Bawah Dua Kolom */
    .detail-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }

    @media (max-width: 820px) {
      .detail-grid {
        grid-template-columns: 1fr;
      }
    }

    .section-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 14px;
    }

    .section-title {
      font-size: 1.05rem;
      font-weight: 700;
    }

    .percent-label {
      font-weight: 700;
      font-size: 0.92rem;
      font-variant-numeric: tabular-nums;
    }

    .progress-track {
      width: 100%;
      height: 12px;
      background: var(--bg-input);
      border-radius: 999px;
      overflow: hidden;
      border: 1px solid var(--border-subtle);
      margin-bottom: 14px;
    }

    .progress-fill {
      height: 100%;
      border-radius: 999px;
      transition: width 0.3s ease;
    }

    .fill-normal {
      background: linear-gradient(90deg, var(--accent-blue), var(--accent-violet));
    }

    .fill-minus {
      background: linear-gradient(90deg, var(--accent-blue), var(--accent-violet), var(--status-minus));
    }

    .status-note {
      padding: 12px 14px;
      border-radius: 12px;
      font-size: 0.88rem;
      line-height: 1.5;
    }

    .note-minus {
      background: rgba(239, 68, 68, 0.14);
      border: 1px solid rgba(239, 68, 68, 0.45);
      color: #FCA5A5;
    }

    .note-safe {
      background: rgba(34, 197, 94, 0.12);
      border: 1px solid rgba(34, 197, 94, 0.38);
      color: #86EFAC;
    }

    /* Rincian Pengeluaran Terbesar */
    .top-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .top-item {
      background: var(--bg-input);
      border: 1px solid var(--border-subtle);
      border-radius: 12px;
      padding: 11px 14px;
    }

    .top-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-bottom: 7px;
      font-size: 0.9rem;
    }

    .top-name {
      font-weight: 600;
    }

    .top-nominal {
      font-weight: 700;
      color: #FDA4AF;
      font-variant-numeric: tabular-nums;
    }

    .mini-bar-track {
      width: 100%;
      height: 6px;
      background: var(--bg-main);
      border-radius: 999px;
      overflow: hidden;
    }

    .mini-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, var(--accent-blue), var(--accent-violet));
      border-radius: 999px;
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

    .cta-link {
      display: inline-block;
      margin-top: 12px;
      color: var(--accent-blue);
      text-decoration: none;
      font-weight: 600;
      font-size: 0.88rem;
    }

    .cta-link:hover {
      text-decoration: underline;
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
        <a href="index.php" class="nav-tab">Pencatat</a>
        <a href="ringkasan-bulanan.php" class="nav-tab active">Ringkasan Bulan Ini</a>
      </nav>
    </header>

    <!-- Header Judul, Indikator Minus/Aman, dan Navigasi Bulan -->
    <section class="page-header">
      <div>
        <h1 class="page-title">Ringkasan Bulan Ini — <?= htmlspecialchars($labelPeriode) ?></h1>
        <div class="status-pills">
          <?php if ($isMinus): ?>
            <span class="status-pill pill-minus-active">Status: Minus</span>
            <span class="status-pill pill-muted">Aman</span>
          <?php else: ?>
            <span class="status-pill pill-aman-active">Status: Aman (Tidak Minus)</span>
            <span class="status-pill pill-muted">Minus</span>
          <?php endif; ?>
        </div>
      </div>

      <div class="month-nav" aria-label="Pilih Bulan">
        <a
          class="month-btn"
          href="?bulan=<?= $prevBulan ?>&tahun=<?= $prevTahun ?>"
          title="Bulan Sebelumnya"
        >&lsaquo;</a>
        <span class="month-label"><?= htmlspecialchars($labelPeriode) ?></span>
        <a
          class="month-btn"
          href="?bulan=<?= $nextBulan ?>&tahun=<?= $nextTahun ?>"
          title="Bulan Berikutnya"
        >&rsaquo;</a>
      </div>
    </section>

    <!-- 3 Kartu Angka Utama Bulan Ini -->
    <section class="summary-grid">
      <article class="card">
        <div class="stat-label">
          <span class="dot dot-blue"></span>
          <span>Saldo Bulan Ini</span>
        </div>
        <div class="stat-value text-blue"><?= htmlspecialchars(formatRupiah($saldoBulanIni)) ?></div>
        <div class="stat-caption">Modal/saldo yang ditetapkan</div>
      </article>

      <article class="card">
        <div class="stat-label">
          <span class="dot dot-violet"></span>
          <span>Total Pengeluaran Bulan Ini</span>
        </div>
        <div class="stat-value text-warn"><?= htmlspecialchars(formatRupiah($totalKeluarBulanIni)) ?></div>
        <div class="stat-caption"><?= count($pengeluaranBulanIni) ?> transaksi tercatat pada bulan ini</div>
      </article>

      <article class="card <?= $isMinus ? 'card-minus' : 'card-safe' ?>">
        <div class="stat-label">
          <span class="dot <?= $isMinus ? 'dot-minus' : 'dot-safe' ?>"></span>
          <span>Sisa Saldo Bulan Ini</span>
        </div>
        <div class="stat-value <?= $isMinus ? 'text-minus' : 'text-safe' ?>">
          <?= htmlspecialchars(formatRupiah($sisaSaldoBulanIni)) ?>
        </div>
        <div class="stat-caption">
          <?= $isMinus
            ? 'Kekurangan dana sebesar ' . htmlspecialchars(formatRupiah(abs($sisaSaldoBulanIni)))
            : 'Saldo masih tersedia dan tidak minus' ?>
        </div>
      </article>
    </section>

    <!-- Detail Pemakaian Saldo & Pengeluaran Terbesar -->
    <section class="detail-grid">
      <article class="card">
        <div class="section-head">
          <h2 class="section-title">Pemakaian Saldo Bulan Ini</h2>
          <span class="percent-label <?= $isMinus ? 'text-minus' : 'text-blue' ?>">
            <?= number_format($persenTerpakai, 0) ?>%<?= $isMinus ? ' (Over 100%)' : '' ?>
          </span>
        </div>

        <div class="progress-track">
          <div
            class="progress-fill <?= $isMinus ? 'fill-minus' : 'fill-normal' ?>"
            style="width: <?= $lebarBar ?>%;"
          ></div>
        </div>

        <?php if ($isMinus): ?>
          <div class="status-note note-minus">
            <strong>Keterangan Bulan Ini:</strong> Pengeluaranmu pada <strong><?= htmlspecialchars($labelPeriode) ?></strong>
            telah melebihi saldo sebesar <strong><?= htmlspecialchars(formatRupiah(abs($sisaSaldoBulanIni))) ?></strong>.
            Kondisi keuangan bulan ini berstatus <strong>MINUS</strong>.
          </div>
        <?php else: ?>
          <div class="status-note note-safe">
            <strong>Keterangan Bulan Ini:</strong> Dari saldo <strong><?= htmlspecialchars(formatRupiah($saldoBulanIni)) ?></strong>,
            kamu masih memiliki sisa saldo sebesar <strong><?= htmlspecialchars(formatRupiah($sisaSaldoBulanIni)) ?></strong>.
            Kondisi keuangan bulan ini <strong>AMAN (tidak minus)</strong>.
          </div>
        <?php endif; ?>
      </article>

      <article class="card">
        <div class="section-head">
          <h2 class="section-title">Pengeluaran Terbesar Bulan Ini</h2>
        </div>

        <?php if (empty($topPengeluaran)): ?>
          <div class="empty-state">
            Belum ada data pengeluaran pada periode <strong><?= htmlspecialchars($labelPeriode) ?></strong>.
            <br />
            <a href="index.php" class="cta-link">&larr; Kembali ke halaman Pencatat untuk input data</a>
          </div>
        <?php else: ?>
          <div class="top-list">
            <?php foreach ($topPengeluaran as $item): ?>
              <?php
                $porsi = $totalKeluarBulanIni > 0
                    ? min(100, ((float) $item['nominal'] / $totalKeluarBulanIni) * 100)
                    : 0;
              ?>
              <div class="top-item">
                <div class="top-row">
                  <span class="top-name"><?= htmlspecialchars($item['nama']) ?></span>
                  <span class="top-nominal"><?= htmlspecialchars(formatRupiah((float) $item['nominal'])) ?></span>
                </div>
                <div class="mini-bar-track">
                  <div class="mini-bar-fill" style="width: <?= number_format($porsi, 1) ?>%;"></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </article>
    </section>
  </div>
</body>
</html>