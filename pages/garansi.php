<?php
include '../config/koneksi.php';

// Proses Klaim Garansi
if (isset($_GET['klaim_id'])) {
    $id = (int) $_GET['klaim_id'];
    mysqli_query($conn, "UPDATE garansi SET status_klaim = 'Sudah Diklaim' WHERE id = $id");
    header("Location: garansi.php");
    exit;
}

include '../layouts/header.php';
include '../layouts/sidebar.php';

$garansi = mysqli_query($conn, "SELECT g.*, p.nama_barang FROM garansi g JOIN produk p ON g.produk_id = p.id ORDER BY g.id DESC");
$today = date('Y-m-d');
?>

<main class="flex-1 flex flex-col overflow-y-auto">
    <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between sticky top-0 z-10">
        <h2 class="text-lg font-bold text-slate-800">Data Garansi Pelanggan</h2>
    </header>

    <div class="p-8">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="mb-4">
                <input type="text" id="cariGaransi" onkeyup="filterTable('cariGaransi', 'tabelGaransi')" placeholder="Cari kode garansi, nama pelanggan, atau no HP..." class="w-full md:w-80 px-4 py-2 rounded-xl border border-slate-200 text-sm">
            </div>

            <div class="overflow-x-auto">
                <table id="tabelGaransi" class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 text-xs uppercase">
                            <th class="pb-3">Kode Garansi</th>
                            <th class="pb-3">Pelanggan</th>
                            <th class="pb-3">Barang</th>
                            <th class="pb-3">Berlaku Sampai</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3 text-right">Klaim</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php while($row = mysqli_fetch_assoc($garansi)): 
                            $aktif = ($row['tgl_expired'] >= $today);
                        ?>
                        <tr>
                            <td class="py-3.5 font-bold text-blue-600"><?= $row['kode_garansi'] ?></td>
                            <td class="py-3.5">
                                <p class="font-semibold text-slate-800"><?= htmlspecialchars($row['nama_pelanggan']) ?></p>
                                <span class="text-xs text-slate-400"><?= htmlspecialchars($row['no_hp']) ?></span>
                            </td>
                            <td class="py-3.5 text-slate-700"><?= htmlspecialchars($row['nama_barang']) ?> (x<?= $row['qty'] ?>)</td>
                            <td class="py-3.5 text-slate-600"><?= date('d M Y', strtotime($row['tgl_expired'])) ?></td>
                            <td class="py-3.5">
                                <?php if($aktif): ?>
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-xs font-bold">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-rose-50 text-rose-600 rounded-lg text-xs font-bold">Kedaluwarsa</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 text-right">
                                <?php if($row['status_klaim'] == 'Belum Diklaim' && $aktif): ?>
                                    <a href="garansi.php?klaim_id=<?= $row['id'] ?>" onclick="return confirm('Tandai garansi ini sudah diklaim pelanggan?')" class="px-3 py-1.5 bg-amber-500 text-white rounded-lg text-xs font-semibold hover:bg-amber-600">
                                        Proses Klaim
                                    </a>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-slate-400"><?= $row['status_klaim'] ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
<script src="../assets/js/app.js"></script>
</body>
</html>