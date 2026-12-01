<?php
include '../config/koneksi.php';
include '../layouts/header.php';
include '../layouts/sidebar.php';

// 1. Hitung Arus Kas (Masuk, Keluar, Saldo Kas)
$q_masuk   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal) as total FROM keuangan WHERE jenis='Masuk'"))['total'] ?? 0;
$q_keluar  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal) as total FROM keuangan WHERE jenis='Keluar'"))['total'] ?? 0;
$saldo_kas = $q_masuk - $q_keluar;

// 2. Hitung Laba Bersih ((Harga Jual - Harga Modal) x Qty - Biaya Operasional)
$q_laba_kotor = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM((p.harga_jual - p.harga_modal) * g.qty) as total 
    FROM garansi g 
    JOIN produk p ON g.produk_id = p.id
"))['total'] ?? 0;

$q_operasional = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(nominal) as total FROM keuangan WHERE kategori='Operasional' AND jenis='Keluar'
"))['total'] ?? 0;

$laba_bersih = $q_laba_kotor - $q_operasional;

// 3. Hitung Garansi Aktif
$today = date('Y-m-d');
$garansi_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as jml FROM garansi WHERE tgl_expired >= '$today'"))['jml'] ?? 0;

// 4. Ambil Stok Menipis (<= 3)
$stok_menipis = mysqli_query($conn, "SELECT * FROM produk WHERE stok <= 3 ORDER BY stok ASC");

// 5. Ambil 5 Transaksi Garansi Terbaru
$transaksi_terbaru = mysqli_query($conn, "SELECT g.*, p.nama_barang FROM garansi g JOIN produk p ON g.produk_id = p.id ORDER BY g.id DESC LIMIT 5");
?>

<main class="flex-1 flex flex-col overflow-y-auto">
    <!-- Topbar -->
    <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between sticky top-0 z-10">
        <h2 class="text-lg font-bold text-slate-800">Dashboard Ringkasan</h2>
        <div class="flex items-center gap-3">
            <span class="text-xs bg-blue-50 text-blue-600 px-3 py-1.5 rounded-full font-semibold">
                <i class="fa-regular fa-calendar mr-1"></i> <?= date('d M Y') ?>
            </span>
        </div>
    </header>

    <div class="p-8 space-y-6">
        <!-- 4 Kartu Statistik -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold text-slate-500 uppercase">Total Pemasukan</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-arrow-trend-up"></i></span>
                </div>
                <p class="text-xl font-bold text-slate-900"><?= rupiah($q_masuk) ?></p>
                <span class="text-[11px] text-slate-400">Saldo Kas: <?= rupiah($saldo_kas) ?></span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold text-slate-500 uppercase">Total Pengeluaran</span>
                    <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center"><i class="fa-solid fa-arrow-trend-down"></i></span>
                </div>
                <p class="text-xl font-bold text-slate-900"><?= rupiah($q_keluar) ?></p>
                <span class="text-[11px] text-slate-400">Kulakan & Operasional</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold text-slate-500 uppercase">Estimasi Laba Bersih</span>
                    <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-sack-dollar"></i></span>
                </div>
                <p class="text-xl font-bold <?= $laba_bersih >= 0 ? 'text-blue-600' : 'text-rose-600' ?>"><?= rupiah($laba_bersih) ?></p>
                <span class="text-[11px] text-slate-400">Profit Kotor: <?= rupiah($q_laba_kotor) ?></span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold text-slate-500 uppercase">Garansi Aktif</span>
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-shield-halved"></i></span>
                </div>
                <p class="text-xl font-bold text-slate-900"><?= $garansi_aktif ?> <span class="text-xs font-normal text-slate-400">Unit</span></p>
                <span class="text-[11px] text-slate-400">Masa berlaku aktif</span>
            </div>
        </div>

        <!-- Baris 2: Transaksi Terbaru & Peringatan Stok -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Tabel Transaksi Terbaru -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-slate-800">Transaksi & Garansi Terbaru</h3>
                    <a href="kasir.php" class="text-xs font-semibold text-blue-600 hover:underline">+ Transaksi Baru</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 text-slate-400 text-xs uppercase">
                                <th class="pb-3">Kode Garansi</th>
                                <th class="pb-3">Pelanggan</th>
                                <th class="pb-3">Produk</th>
                                <th class="pb-3">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php while($row = mysqli_fetch_assoc($transaksi_terbaru)): ?>
                            <tr>
                                <td class="py-3 font-semibold text-blue-600"><?= $row['kode_garansi'] ?></td>
                                <td class="py-3"><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                <td class="py-3 text-slate-600"><?= htmlspecialchars($row['nama_barang']) ?> (x<?= $row['qty'] ?>)</td>
                                <td class="py-3 font-semibold"><?= rupiah($row['total_harga']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Panel Peringatan Stok Menipis -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Peringatan Stok Menipis
                </h3>
                <div class="space-y-3">
                    <?php if(mysqli_num_rows($stok_menipis) > 0): ?>
                        <?php while($s = mysqli_fetch_assoc($stok_menipis)): ?>
                        <div class="flex items-center justify-between p-3 rounded-xl bg-amber-50/70 border border-amber-100">
                            <div>
                                <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($s['nama_barang']) ?></p>
                                <span class="text-xs text-rose-600 font-semibold">Sisa: <?= $s['stok'] ?> unit</span>
                            </div>
                            <a href="stok.php" class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Restock
                            </a>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-sm text-slate-400">Semua stok barang dalam kondisi aman.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<script src="../assets/js/app.js"></script>
</body>
</html>