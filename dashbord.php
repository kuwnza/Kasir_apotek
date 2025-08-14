<?php
include 'koneksi.php';
session_start();

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);


if (!isset($_SESSION['admin'])) {
    header("Location: login/login.php");
    exit();
}

// // Cek role
// if ($_SESSION['admin']['role'] == 'kasir') {
//     // Kasir hanya boleh ke keranjang
//     header("Location: keranjang/keranjang.php");
//     exit();
// }


// Total stok barang
$queryStok = $koneksi->query("SELECT SUM(stok) AS total_stok FROM produk");
$total_stok = $queryStok->fetch_assoc()['total_stok'] ?? 0;

// Uang Masuk (Total Penjualan)
$queryIn = $koneksi->query("SELECT SUM(total) AS total_in FROM transaksi");
$total_in = $queryIn->fetch_assoc()['total_in'] ?? 0;

// Uang Keluar (Modal dari barang terjual)
$queryOut = $koneksi->query("SELECT SUM(modal) AS total_out FROM transaksi");
$total_out = $queryOut->fetch_assoc()['total_out'] ?? 0;

// Keuntungan (Laba Kotor)
$total_keuntungan = $total_in - $total_out;


// Tahun yang dipilih untuk chart (default tahun sekarang)
$tahunDipilih = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

// Cek bulan apa saja yang ada transaksi
$qBulan = $koneksi->query("SELECT DISTINCT MONTH(tanggal_transaksi) as bulan FROM transaksi WHERE YEAR(tanggal_transaksi) = $tahunDipilih");
$bulanArr = [];
while ($b = $qBulan->fetch_assoc()) $bulanArr[] = (int)$b['bulan'];

if (count($bulanArr) === 1) {
    // Hanya ada transaksi di 1 bulan, tampilkan per hari
    $bulan = $bulanArr[0];
    $hariAkhir = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahunDipilih);

    // Inisialisasi array keuntungan per hari
    $labelsKeuntungan = [];
    $dataKeuntungan = [];
    for ($i = 1; $i <= $hariAkhir; $i++) {
        $labelsKeuntungan[] = sprintf('%02d', $i);
        $dataKeuntungan[$i] = 0;
    }

    $qHarian = $koneksi->query("
        SELECT DAY(tanggal_transaksi) as hari, SUM(total - IFNULL(modal,0)) as keuntungan
        FROM transaksi
        WHERE YEAR(tanggal_transaksi) = $tahunDipilih AND MONTH(tanggal_transaksi) = $bulan
        GROUP BY hari
    ");
    while ($row = $qHarian->fetch_assoc()) {
        $dataKeuntungan[(int)$row['hari']] = (float)$row['keuntungan'];
    }
    $dataKeuntungan = array_values($dataKeuntungan);
    $labelChart = "Keuntungan Harian Bulan " . date('F', mktime(0,0,0,$bulan,1));
} else {
    // Ada transaksi di lebih dari 1 bulan, tampilkan per bulan
    $labelsKeuntungan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $dataKeuntungan = array_fill(0, 12, 0);

    $qBulanan = $koneksi->query("
        SELECT MONTH(tanggal_transaksi) as bulan, SUM(total - IFNULL(modal,0)) as keuntungan
        FROM transaksi
        WHERE YEAR(tanggal_transaksi) = $tahunDipilih
        GROUP BY bulan
    ");
    while ($row = $qBulanan->fetch_assoc()) {
        $dataKeuntungan[(int)$row['bulan'] - 1] = (float)$row['keuntungan'];
    }
    $labelChart = "Keuntungan Bulanan Tahun " . $tahunDipilih;
}

// Tahun options for the dropdown
$tahunOptions = [];
$tahunQuery = $koneksi->query("SELECT DISTINCT YEAR(tanggal_transaksi) as tahun FROM transaksi ORDER BY tahun DESC");
while ($row = $tahunQuery->fetch_assoc()) $tahunOptions[] = $row['tahun'];

$resulttransaksi = $koneksi->query("SELECT id, tanggal_transaksi, total FROM transaksi ORDER BY tanggal_transaksi DESC LIMIT 10");

$queryTerlaris = $koneksi->query("
    SELECT 
        p.id,
        p.nama,
        k.kategori,
        p.stok,
        COALESCE(SUM(dt.jumlah), 0) AS total_terjual
    FROM produk p
    JOIN kategori k ON p.kategori_id = k.id
    LEFT JOIN detail_transaksi dt ON dt.nama_produk = p.nama
    GROUP BY p.id, p.nama, k.kategori, p.stok
    ORDER BY total_terjual DESC
");

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apotek Sehat - Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #1a7f8a;
            --secondary: #5cb8a7;
            --accent: #f5a623;
            --light: #f8f9fa;
            --dark: #343a40;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary) 0%, #0d5e69 100%);
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
        }

        .nav-item {
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-item:hover,
        .nav-item.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 3px solid var(--accent);
        }

        .card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-radius: 12px;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-card-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }

        .stat-card-success {
            background: linear-gradient(135deg, #4CAF50 0%, #81C784 100%);
        }

        .stat-card-warning {
            background: linear-gradient(135deg, #FF9800 0%, #FBC02D 100%);
        }

        .stat-card-danger {
            background: linear-gradient(135deg, #F44336 0%, #E57373 100%);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
                overflow: hidden;
            }

            .sidebar .nav-text {
                display: none;
            }
        }
    </style>
</head>

<body class="flex h-screen">
    <!-- Sidebar -->
    <div class="sidebar w-64 text-white flex flex-col">
        <div href="profil.php" class="p-6 flex items-center space-x-4">
            <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center">
                <img class="profile-picture" src="uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Profile Image">
            </div>
            <div class="font-medium">
                <h2><?= htmlspecialchars($_SESSION['admin']['nama']); ?></h2>
                <div class="text-sm opacity-70"><?= htmlspecialchars($_SESSION['admin']['role']); ?></div>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 space-y-2">
            <a href="#" class="nav-item active flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span class="nav-text ml-3">Dashboard</span>
            </a>
            <a href="member/member.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span class="nav-text ml-3">Member</span>
            </a>
             <?php if ($_SESSION['admin']['role'] === 'kasir') : ?>
            <a href="keranjang/keranjang.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">keranjang</span>
            </a>
            <?php endif;?>  
            <?php if ($_SESSION['admin']['role'] === 'super_admin') : ?>
                <a href="admin/admin.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="nav-text ml-3">Staff</span>
                </a>
                <a href="kategori/kategori.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <span class="nav-text ml-3">Kategori Obat</span>
                </a>
                <a href="produk/produk.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2H5a2 2 0 00-2 2v2M7 7h10" />
                    </svg>
                    <span class="nav-text ml-3">Stok Obat</span>
                </a>
            <?php endif; ?>
            <a href="transaksi/transaksi.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">laporan</span>
            </a>
        </nav>

        <!-- Logout -->
        <div class="p-4">
            <a href="login/logout.php" class="flex items-center px-4 py-3 rounded-lg text-white bg-red-500 hover:bg-red-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="nav-text ml-3">Keluar</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Bar -->
        <header class="bg-white shadow-sm">
            <div class="flex items-center justify-between px-6 py-4">
                <h1 class="text-2xl font-semibold text-gray-800">Dashboard Apotek</h1>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <input type="text" placeholder="Cari..." class="pl-10 pr-4 py-2 rounded-full border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 absolute left-3 top-2.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <a href="profil.php" class="flex items-center space-x-2">
                        <img src="uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Foto profil admin apotek dengan jas lab putih" class="w-10 h-10 rounded-full">
                        <span class="font-medium">Admin Apotek</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <main class="flex-1 overflow-y-auto p-6 bg-gray-50">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="card stat-card-primary text-white">
                    <div class="p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium opacity-80">Total Stok Obat</p>
                                <h3 class="text-2xl font-bold"><?= number_format($total_stok); ?> Unit</h3>
                            </div>
                            <div class="p-3 rounded-lg bg-white bg-opacity-20">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2H5a2 2 0 00-2 2v2M7 7h10" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm opacity-90">+128 dari bulan lalu</p>
                    </div>
                </div>

                <div class="card stat-card-success text-white">
                    <div class="p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium opacity-80">Pendapatan Hari Ini</p>
                                <h3 class="text-2xl font-bold">Rp<?= number_format($total_in, 0, ',', '.') ?></h3>
                            </div>
                            <div class="p-3 rounded-lg bg-white bg-opacity-20">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm opacity-90">+12% dari kemarin</p>
                    </div>
                </div>

                <div class="card stat-card-warning text-white">
                    <div class="p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium opacity-80">Total Modal</p>
                                <h3 class="text-2xl font-bold">Rp<?= number_format($total_out, 0, ',', '.') ?></h3>
                            </div>
                            <div class="p-3 rounded-lg bg-white bg-opacity-20">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm opacity-90">+8% dari bulan lalu</p>
                    </div>
                </div>

                <div class="card stat-card-danger text-white">
                    <div class="p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm font-medium opacity-80">Keuntungan Bersih</p>
                                <h3 class="text-2xl font-bold">Rp<?= $total_keuntungan >= 0 ? 'Rp' . number_format($total_keuntungan, 0, ',', '.') : 'Rugi' . number_format($total_keuntungan, 0, ',', '.') ?></h3>
                            </div>
                            <div class="p-3 rounded-lg bg-white bg-opacity-20">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                            </div>
                        </div>
                        <p class="mt-2 text-sm opacity-90">+22% dari bulan lalu</p>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Monthly Profit Chart -->
                <div class="card bg-white p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-800"><?= $labelChart ?></h2>
                        <!-- Dropdown tahun di sini -->
                    </div>
                    <canvas id="profitChart" class="w-full" height="300"></canvas>
                </div>

                <!-- Stock & Expiry Chart -->
                <div class="card bg-white p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Status Stok Obat</h2>
                        <span class="text-sm text-gray-500">Update: Hari Ini</span>
                    </div>
                    <canvas id="stockChart" class="w-full" height="300"></canvas>
                </div>
            </div>

            <!-- Transactions & Low Stock -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Transactions -->
                <div class="card bg-white p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Transaksi Terakhir</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php while ($row = $resulttransaksi->fetch_assoc()): ?>
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap">
                                            TRX-<?= str_pad($row['id'], 5, "0", STR_PAD_LEFT) ?>
                                        </td>
                                        <td class="px-4 py-2 whitespace-nowrap">
                                            <?= date('d M Y', strtotime($row['tanggal_transaksi'])) ?>
                                        </td>
                                        <td class="px-4 py-2 whitespace-nowrap">
                                            Rp<?= number_format($row['total'], 0, ',', '.') ?>
                                        </td>
                                        <td class="px-4 py-2 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                Lunas
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 text-center">
                        <a href="transaksi/transaksi.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Lihat Semua Transaksi →</a>
                    </div>
                </div>

                <!-- Low Stock Items -->
                <div class="card bg-white p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Obat Hampir Habis</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Obat</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php while ($row = $queryTerlaris->fetch_assoc()):
                                    // Hitung persentase stok (misal max stok anggap 50)
                                    $max_stok = 50;
                                    $persentase = ($row['stok'] / $max_stok) * 100;
                                    $warna = $persentase <= 20 ? 'bg-red-600' : ($persentase <= 40 ? 'bg-yellow-500' : 'bg-green-500');
                                ?>
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap"><?= htmlspecialchars($row['nama']) ?></td>
                                        <td class="px-4 py-2 whitespace-nowrap"><?= htmlspecialchars($row['kategori']) ?></td>
                                        <td class="px-4 py-2 whitespace-nowrap">
                                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                                <div class="<?= $warna ?> h-2.5 rounded-full" style="width: <?= min(100, $persentase) ?>%"></div>
                                            </div>
                                            <span class="text-xs <?= $warna == 'bg-red-600' ? 'text-red-600' : 'text-yellow-600' ?>">
                                                <?= $row['stok'] ?> dus
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 whitespace-nowrap">
                                            <a href="produk/editproduk.php?id=<?= $row['id'] ?>" class="text-xs bg-blue-500 hover:bg-blue-600 text-white py-1 px-2 rounded">Restok</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 text-center">
                        <a href="produk/produk.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Lihat Semua Stok →</a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Initialize Profit Chart
        const profitLabels = <?php echo json_encode($labelsKeuntungan); ?>;
        const profitData = <?php echo json_encode($dataKeuntungan); ?>;
        const profitCtx = document.getElementById('profitChart').getContext('2d');
        const profitChart = new Chart(profitCtx, {
            type: 'bar',
            data: {
                labels: profitLabels,
                datasets: [{
                    label: 'Keuntungan (Rp)',
                    data: profitData,
                    backgroundColor: '#1a7f8a',
                    borderColor: '#1a7f8a',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Rp' + context.raw.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });

        // Initialize Stock Chart
        const stockCtx = document.getElementById('stockChart').getContext('2d');
        const stockChart = new Chart(stockCtx, {
            type: 'doughnut',
            data: {
                labels: ['Stok Aman', 'Hampir Habis', 'Kadaluarsa'],
                datasets: [{
                    data: [85, 10, 5],
                    backgroundColor: [
                        '#4CAF50',
                        '#FFC107',
                        '#F44336'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.raw + '%';
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>