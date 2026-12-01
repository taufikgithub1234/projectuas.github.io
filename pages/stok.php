<?php
include '../config/koneksi.php';

// Tambah Produk Baru
if (isset($_POST['tambah_produk'])) {
    $kode     = mysqli_real_escape_string($conn, $_POST['kode_barang']);
    $nama     = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $modal    = (int) $_POST['harga_modal'];
    $jual     = (int) $_POST['harga_jual'];
    $stok     = (int) $_POST['stok'];
    $garansi  = (int) $_POST['garansi_bulan'];

    mysqli_query($conn, "INSERT INTO produk (kode_barang, nama_barang, kategori, harga_modal, harga_jual, stok, garansi_bulan) VALUES ('$kode', '$nama', '$kategori', $modal, $jual, $stok, $garansi)");

    // Jika stok awal > 0, otomatis catat pengeluaran kulakan
    if ($stok > 0) {
        $total_kulakan = $modal * $stok;
        $tgl = date('Y-m-d');
        mysqli_query($conn, "INSERT INTO keuangan (tanggal, keterangan, kategori, jenis, nominal) VALUES ('$tgl', 'Kulakan Awal: $nama ($stok unit)', 'Kulakan Stok', 'Keluar', $total_kulakan)");
    }
    header("Location: stok.php");
    exit;
}

// Proses Restock Barang Lama
if (isset($_POST['restock_produk'])) {
    $id         = (int) $_POST['produk_id'];
    $tambah_qty = (int) $_POST['tambah_qty'];
    $p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM produk WHERE id = $id"));

    if ($p && $tambah_qty > 0) {
        mysqli_query($conn, "UPDATE produk SET stok = stok + $tambah_qty WHERE id = $id");
        $biaya = $p['harga_modal'] * $tambah_qty;
        $tgl   = date('Y-m-d');
        mysqli_query($conn, "INSERT INTO keuangan (tanggal, keterangan, kategori, jenis, nominal) VALUES ('$tgl', 'Restock: {$p['nama_barang']} (+$tambah_qty unit)', 'Kulakan Stok', 'Keluar', $biaya)");
    }
    header("Location: stok.php");
    exit;
}

include '../layouts/header.php';
include '../layouts/sidebar.php';

$produk = mysqli_query($conn, "SELECT * FROM produk ORDER BY id DESC");
?>

<main class="flex-1 flex flex-col overflow-y-auto">
    <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between sticky top-0 z-10">
        <h2 class="text-lg font-bold text-slate-800">Manajemen Stok & Master Garansi</h2>
        <button onclick="toggleModal('modalTambahProduk')" class="px-4 py-2 bg-blue-600 text-white text-xs font-semibold rounded-xl hover:bg-blue-700">
            + Tambah Barang Baru
        </button>
    </header>

    <div class="p-8 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="mb-4 flex justify-between items-center">
                <input type="text" id="cariStok" onkeyup="filterTable('cariStok', 'tabelStok')" placeholder="Cari kode atau nama barang..." class="w-full md:w-72 px-4 py-2 rounded-xl border border-slate-200 text-sm">
            </div>

            <div class="overflow-x-auto">
                <table id="tabelStok" class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 text-xs uppercase">
                            <th class="pb-3">Kode</th>
                            <th class="pb-3">Nama Barang</th>
                            <th class="pb-3">Harga Modal</th>
                            <th class="pb-3">Harga Jual</th>
                            <th class="pb-3">Garansi</th>
                            <th class="pb-3">Stok</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php while($row = mysqli_fetch_assoc($produk)): ?>
                        <tr>
                            <td class="py-3.5 font-mono text-xs text-slate-500"><?= $row['kode_barang'] ?></td>
                            <td class="py-3.5 font-semibold text-slate-800"><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td class="py-3.5 text-slate-500"><?= rupiah($row['harga_modal']) ?></td>
                            <td class="py-3.5 font-semibold text-slate-800"><?= rupiah($row['harga_jual']) ?></td>
                            <td class="py-3.5"><span class="px-2.5 py-1 bg-indigo-50 text-indigo-600 rounded-lg text-xs font-semibold"><?= $row['garansi_bulan'] ?> Bulan</span></td>
                            <td class="py-3.5">
                                <?php if($row['stok'] <= 3): ?>
                                    <span class="px-2.5 py-1 bg-rose-50 text-rose-600 rounded-lg text-xs font-bold"><?= $row['stok'] ?> (Menipis)</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-bold"><?= $row['stok'] ?> Unit</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 text-right">
                                <form method="POST" class="inline-flex items-center gap-1">
                                    <input type="hidden" name="produk_id" value="<?= $row['id'] ?>">
                                    <input type="number" name="tambah_qty" min="1" value="5" class="w-14 px-2 py-1 border border-slate-200 rounded-lg text-xs text-center">
                                    <button type="submit" name="restock_produk" class="px-3 py-1 bg-slate-900 text-white rounded-lg text-xs font-semibold hover:bg-slate-700">+ Restock</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah Barang -->
<div id="modalTambahProduk" class="fixed inset-0 bg-slate-900/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4">
        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-800">Tambah Produk Baru</h3>
            <button onclick="toggleModal('modalTambahProduk')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" class="space-y-3 text-sm">
            <input type="text" name="kode_barang" placeholder="Kode Barang (Misal: BRG-005)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            <input type="text" name="nama_barang" placeholder="Nama Barang" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            <input type="text" name="kategori" placeholder="Kategori (Elektronik / Aksesoris)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            <div class="grid grid-cols-2 gap-3">
                <input type="number" name="harga_modal" placeholder="Harga Modal (Rp)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
                <input type="number" name="harga_jual" placeholder="Harga Jual (Rp)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <input type="number" name="stok" placeholder="Stok Awal" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
                <input type="number" name="garansi_bulan" placeholder="Garansi (Bulan)" required class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl">
            </div>
            <button type="submit" name="tambah_produk" class="w-full py-2.5 bg-blue-600 text-white font-semibold rounded-xl hover:bg-blue-700">Simpan Barang</button>
        </form>
    </div>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>