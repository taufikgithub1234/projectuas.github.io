<?php
include '../config/koneksi.php';

// Input Kas Manual (Modal Awal / Operasional)
if (isset($_POST['simpan_kas'])) {
    $tanggal    = $_POST['tanggal'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $kategori   = mysqli_real_escape_string($conn, $_POST['kategori']);
    $jenis      = $_POST['jenis'];
    $nominal    = (int) $_POST['nominal'];

    mysqli_query($conn, "INSERT INTO keuangan (tanggal, keterangan, kategori, jenis, nominal) VALUES ('$tanggal', '$keterangan', '$kategori', '$jenis', $nominal)");
    header("Location: keuangan.php");
    exit;
}

include '../layouts/header.php';
include '../layouts/sidebar.php';

// Hitung Ringkasan Keuangan
$total_modal  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal) as total FROM keuangan WHERE kategori='Modal Awal' AND jenis='Masuk'"))['total'] ?? 0;
$total_masuk  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal) as total FROM keuangan WHERE jenis='Masuk'"))['total'] ?? 0;
$total_keluar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(nominal) as total FROM keuangan WHERE jenis='Keluar'"))['total'] ?? 0;
$saldo_kas    = $total_masuk - $total_keluar;

// Hitung Laba Bersih ((Harga Jual - Harga Modal) x Qty - Biaya Operasional)
$laba_kotor = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM((p.harga_jual - p.harga_modal) * g.qty) as total 
    FROM garansi g 
    JOIN produk p ON g.produk_id = p.id
"))['total'] ?? 0;

$biaya_ops = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(nominal) as total FROM keuangan WHERE kategori='Operasional' AND jenis='Keluar'
"))['total'] ?? 0;

$laba_bersih = $laba_kotor - $biaya_ops;

$kas = mysqli_query($conn, "SELECT * FROM keuangan ORDER BY id DESC");
?>

<main class="flex-1 flex flex-col overflow-y-auto">
    <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between sticky top-0 z-10">
        <h2 class="text-lg font-bold text-slate-800">Buku Kas & Laporan Laba</h2>
        <button onclick="toggleModal('modalKas')" class="px-4 py-2 bg-blue-600 text-white text-xs font-semibold rounded-xl hover:bg-blue-700">
            + Catat Kas Manual
        </button>
    </header>

    <div class="p-8 space-y-6">
        <!-- 4 Kartu Ringkasan Keuangan -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 uppercase">Total Pemasukan</span>
                <p class="text-xl font-bold text-emerald-600 mt-1"><?= rupiah($total_masuk) ?></p>
                <span class="text-[11px] text-slate-400">Termasuk Modal: <?= rupiah($total_modal) ?></span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 uppercase">Total Pengeluaran</span>
                <p class="text-xl font-bold text-rose-600 mt-1"><?= rupiah($total_keluar) ?></p>
                <span class="text-[11px] text-slate-400">Kulakan Stok & Operasional</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 uppercase">Sisa Saldo Kas</span>
                <p class="text-xl font-bold <?= $saldo_kas >= 0 ? 'text-slate-900' : 'text-rose-600' ?> mt-1"><?= rupiah($saldo_kas) ?></p>
                <span class="text-[11px] text-slate-400">Uang kas tersedia saat ini</span>
            </div>
            <div class="bg-blue-600 p-5 rounded-2xl shadow-sm text-white">
                <span class="text-xs font-semibold text-blue-100 uppercase">Laba Bersih Usaha</span>
                <p class="text-xl font-bold mt-1"><?= rupiah($laba_bersih) ?></p>
                <span class="text-[11px] text-blue-100">Profit jual - biaya operasional</span>
            </div>
        </div>

        <!-- Tabel Riwayat Arus Kas -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 mb-4">
                <h3 class="font-bold text-slate-800">Riwayat Arus Kas</h3>
                <input type="text" id="cariKas" onkeyup="filterTable('cariKas', 'tabelKas')" placeholder="Cari keterangan atau kategori..." class="w-full md:w-72 px-4 py-2 rounded-xl border border-slate-200 text-sm">
            </div>
            <div class="overflow-x-auto">
                <table id="tabelKas" class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 text-xs uppercase">
                            <th class="pb-3">Tanggal</th>
                            <th class="pb-3">Keterangan</th>
                            <th class="pb-3">Kategori</th>
                            <th class="pb-3">Jenis</th>
                            <th class="pb-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php while($row = mysqli_fetch_assoc($kas)): ?>
                        <tr>
                            <td class="py-3.5 text-slate-500"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                            <td class="py-3.5 font-medium text-slate-800"><?= htmlspecialchars($row['keterangan']) ?></td>
                            <td class="py-3.5"><span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg text-xs"><?= $row['kategori'] ?></span></td>
                            <td class="py-3.5">
                                <?php if($row['jenis'] == 'Masuk'): ?>
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-bold">Masuk</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-rose-50 text-rose-600 rounded-lg text-xs font-bold">Keluar</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 text-right font-bold <?= $row['jenis'] == 'Masuk' ? 'text-emerald-600' : 'text-rose-600' ?>">
                                <?= ($row['jenis'] == 'Masuk' ? '+ ' : '- ') . rupiah($row['nominal']) ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Catat Kas Manual -->
<div id="modalKas" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4">
        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-800">Catat Transaksi Kas Manual</h3>
            <button onclick="toggleModal('modalKas')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-3 text-sm">
            <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            <input type="text" name="keterangan" placeholder="Keterangan (Misal: Modal Awal / Bayar Listrik)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            <select name="kategori" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
                <option value="Modal Awal">Modal Awal</option>
                <option value="Operasional">Operasional</option>
            </select>
            <select name="jenis" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
                <option value="Masuk">Pemasukan (Masuk)</option>
                <option value="Keluar">Pengeluaran (Keluar)</option>
            </select>
            <input type="number" name="nominal" placeholder="Nominal (Rp)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            <button type="submit" name="simpan_kas" class="w-full py-2.5 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700">Simpan Catatan</button>
        </form>
    </div>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>