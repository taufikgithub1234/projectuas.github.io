<?php
include '../config/koneksi.php';

$kode = isset($_GET['kode']) ? mysqli_real_escape_string($conn, trim($_GET['kode'])) : '';
$data = null;

if ($kode !== '') {
    $q = mysqli_query($conn, "SELECT g.*, p.nama_barang FROM garansi g JOIN produk p ON g.produk_id = p.id WHERE g.kode_garansi = '$kode'");
    $data = mysqli_fetch_assoc($q);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Garansi Digital — Kawal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-slate-50 min-h-screen flex flex-col items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-sm p-8 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-bold text-xl mx-auto shadow-sm">K</div>
            <h1 class="text-xl font-bold text-slate-900">Cek Garansi Produk</h1>
            <p class="text-xs text-slate-500">Masukkan kode garansi yang tertera pada nota pembelian Anda.</p>
        </div>

        <form method="GET" class="flex gap-2">
            <input type="text" name="kode" value="<?= htmlspecialchars($kode) ?>" placeholder="Contoh: WRT-2026001" required class="flex-1 px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-blue-500 uppercase">
            <button type="submit" class="px-5 py-3 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700">Cek</button>
        </form>

        <?php if ($kode !== ''): ?>
            <?php if ($data): 
                $aktif = ($data['tgl_expired'] >= date('Y-m-d'));
            ?>
            <div class="p-5 rounded-2xl border <?= $aktif ? 'bg-emerald-50/60 border-emerald-200' : 'bg-rose-50/60 border-rose-200' ?> space-y-3">
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold text-slate-500"><?= $data['kode_garansi'] ?></span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= $aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                        <?= $aktif ? 'GARANSI AKTIF' : 'KEDALUWARSA' ?>
                    </span>
                </div>
                <div>
                    <p class="text-xs text-slate-400">Produk</p>
                    <p class="font-bold text-slate-900"><?= htmlspecialchars($data['nama_barang']) ?> (x<?= $data['qty'] ?>)</p>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-slate-200/60">
                    <div>
                        <span class="text-slate-400 block">Nama Pembeli</span>
                        <span class="font-semibold text-slate-800"><?= htmlspecialchars($data['nama_pelanggan']) ?></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Berlaku Hingga</span>
                        <span class="font-semibold text-slate-800"><?= date('d M Y', strtotime($data['tgl_expired'])) ?></span>
                    </div>
                </div>
                <div class="text-xs pt-1">
                    <span class="text-slate-400">Status Klaim: </span>
                    <span class="font-semibold text-slate-700"><?= $data['status_klaim'] ?></span>
                </div>
            </div>
            <?php else: ?>
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-center text-xs text-rose-600 font-semibold">
                Kode garansi tidak ditemukan. Periksa kembali nomor nota Anda.
            </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="text-center pt-2">
            <a href="dashboard.php" class="text-xs text-slate-400 hover:text-blue-600"><i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Dashboard Admin</a>
        </div>
    </div>

</body>
</html>