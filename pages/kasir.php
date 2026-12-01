<?php
include '../config/koneksi.php';

$sukses_nota = null;

// Proses Simpan Transaksi
if (isset($_POST['proses_transaksi'])) {
    $produk_id      = (int) $_POST['produk_id'];
    $qty            = (int) $_POST['qty'];
    $nama_pelanggan = mysqli_real_escape_string($conn, $_POST['nama_pelanggan']);
    $no_hp          = mysqli_real_escape_string($conn, $_POST['no_hp']);

    $produk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM produk WHERE id = $produk_id"));

    if ($produk && $produk['stok'] >= $qty && $qty > 0) {
        $total_harga  = $produk['harga_jual'] * $qty;
        $tgl_beli     = date('Y-m-d');
        $bulan_garansi = (int) $produk['garansi_bulan'];
        $tgl_expired  = date('Y-m-d', strtotime("+$bulan_garansi months", strtotime($tgl_beli)));
        $kode_garansi = "WRT-" . date('Ymd') . rand(100, 999);

        // 1. Potong Stok Barang
        mysqli_query($conn, "UPDATE produk SET stok = stok - $qty WHERE id = $produk_id");

        // 2. Catat Pemasukan ke Keuangan
        $ket_kas = "Penjualan $kode_garansi ($nama_pelanggan - {$produk['nama_barang']} x$qty)";
        mysqli_query($conn, "INSERT INTO keuangan (tanggal, keterangan, kategori, jenis, nominal) VALUES ('$tgl_beli', '$ket_kas', 'Penjualan', 'Masuk', $total_harga)");

        // 3. Terbitkan Kartu Garansi Digital
        mysqli_query($conn, "INSERT INTO garansi (kode_garansi, nama_pelanggan, no_hp, produk_id, qty, total_harga, tgl_beli, tgl_expired) VALUES ('$kode_garansi', '$nama_pelanggan', '$no_hp', $produk_id, $qty, $total_harga, '$tgl_beli', '$tgl_expired')");

        $sukses_nota = [
            'kode'      => $kode_garansi,
            'pelanggan' => $nama_pelanggan,
            'barang'    => $produk['nama_barang'],
            'qty'       => $qty,
            'total'     => $total_harga,
            'expired'   => $tgl_expired
        ];
    }
}

include '../layouts/header.php';
include '../layouts/sidebar.php';

$daftar_produk = mysqli_query($conn, "SELECT * FROM produk WHERE stok > 0 ORDER BY nama_barang ASC");
?>

<main class="flex-1 flex flex-col overflow-y-auto">
    <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between sticky top-0 z-10">
        <h2 class="text-lg font-bold text-slate-800">Kasir & Penerbitan Garansi Otomatis</h2>
    </header>

    <div class="p-8 max-w-4xl">
        <?php if ($sukses_nota): ?>
        <!-- Notifikasi Nota Berhasil -->
        <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-2xl p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-md">Transaksi Berhasil</span>
                <h3 class="text-lg font-bold text-slate-900 mt-2">Kode Garansi: <?= $sukses_nota['kode'] ?></h3>
                <p class="text-sm text-slate-600">Pelanggan: <b><?= htmlspecialchars($sukses_nota['pelanggan']) ?></b> • <?= htmlspecialchars($sukses_nota['barang']) ?> (x<?= $sukses_nota['qty'] ?>) • Total: <b><?= rupiah($sukses_nota['total']) ?></b></p>
                <p class="text-xs text-emerald-700 mt-1">Stok otomatis berkurang, kas bertambah, dan garansi aktif hingga <b><?= date('d M Y', strtotime($sukses_nota['expired'])) ?></b>.</p>
            </div>
            <a href="cek_garansi.php?kode=<?= $sukses_nota['kode'] ?>" target="_blank" class="px-4 py-2.5 bg-emerald-600 text-white text-xs font-semibold rounded-xl hover:bg-emerald-700 whitespace-nowrap">
                Lihat Kartu Garansi
            </a>
        </div>
        <?php endif; ?>

        <!-- Form Input Transaksi -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Pilih Produk (Stok Tersedia)</label>
                    <select name="produk_id" required class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500">
                        <option value="">-- Pilih Barang yang Dibeli --</option>
                        <?php while($p = mysqli_fetch_assoc($daftar_produk)): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['nama_barang']) ?> — <?= rupiah($p['harga_jual']) ?> (Stok: <?= $p['stok'] ?> | Garansi: <?= $p['garansi_bulan'] ?> Bln)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Jumlah Beli (Qty)</label>
                        <input type="number" name="qty" min="1" value="1" required class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-2">Nama Pelanggan</label>
                         <input type="text" name="nama_pelanggan" placeholder="Contoh: Andi Wijaya" required class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase mb-2">No. WhatsApp Pelanggan</label>
                        <input type="text" name="no_hp" placeholder="0812xxxxxxxx" required class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end">
                    <button type="submit" name="proses_transaksi" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-check-circle"></i> Proses Transaksi & Terbitkan Garansi
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
<script src="../assets/js/app.js"></script>
</body>
</html>