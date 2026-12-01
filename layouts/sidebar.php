<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col justify-between hidden md:flex">
    <div>
        <!-- Brand Logo -->
        <div class="h-16 flex items-center gap-3 px-6 border-b border-slate-100">
            <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                K
            </div>
            <div>
                <h1 class="font-bold text-lg tracking-tight text-slate-900 leading-none">Kawal</h1>
                <span class="text-[11px] text-slate-400 font-medium">Kas • Warranty • Stok</span>
            </div>
        </div>

        <!-- Menu Navigasi -->
        <nav class="p-4 space-y-1.5">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page == 'dashboard.php' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:bg-slate-50' ?>">
                <i class="fa-solid fa-chart-pie w-5"></i> Dashboard
            </a>
            <a href="kasir.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page == 'kasir.php' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:bg-slate-50' ?>">
                <i class="fa-solid fa-cash-register w-5"></i> Kasir / Transaksi
            </a>
            <a href="stok.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page == 'stok.php' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:bg-slate-50' ?>">
                <i class="fa-solid fa-boxes-stacked w-5"></i> Stok Barang
            </a>
            <a href="keuangan.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page == 'keuangan.php' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:bg-slate-50' ?>">
                <i class="fa-solid fa-wallet w-5"></i> Keuangan
            </a>
            <a href="garansi.php" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page == 'garansi.php' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:bg-slate-50' ?>">
                <i class="fa-solid fa-shield-halved w-5"></i> Data Garansi
            </a>
        </nav>
    </div>

    <!-- Link Halaman Publik -->
    <div class="p-4 border-t border-slate-100">
        <a href="cek_garansi.php" target="_blank" class="flex items-center justify-between w-full px-4 py-3 rounded-xl bg-slate-900 text-white text-xs font-medium hover:bg-slate-800 transition">
            <span><i class="fa-solid fa-globe mr-2 text-blue-400"></i> Cek Garansi Publik</span>
            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
        </a>
    </div>
</aside>