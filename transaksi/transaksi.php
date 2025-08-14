<?php
include "../koneksi.php";
require_once 'FonnteWhatsapp.php';

date_default_timezone_set('Asia/Jakarta');
$now = date('Y-m-d H:i:s');

session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../login/login.php");
    exit();
}

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Pagination setup
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Ambil data produk dari database
$sql = "SELECT * FROM produk";
$result = $koneksi->query($sql);

// Filter
$bln = isset($_GET['bulan']) ? (int)$_GET['bulan'] : null;
$thn = isset($_GET['tahun']) ? (int)$_GET['tahun'] : null;

$sql_transaksi = "SELECT transaksi.*, 
                         member.nama AS nama_member,
                         member.no_tlpn AS nomor_telp,
                         admin.nama AS nama_admin
                  FROM transaksi
                  LEFT JOIN member ON transaksi.id_member = member.id
                  LEFT JOIN admin ON transaksi.id_admin = admin.id
                  WHERE 1=1";

if ($bln) {
    $sql_transaksi .= " AND MONTH(transaksi.tanggal_transaksi) = $bln";
}
if ($thn) {
    $sql_transaksi .= " AND YEAR(transaksi.tanggal_transaksi) = $thn";
}

$sql_transaksi .= " ORDER BY transaksi.tanggal_transaksi DESC LIMIT $limit OFFSET $offset";

$result_transaksi = $koneksi->query($sql_transaksi);

while ($row = $result_transaksi->fetch_assoc()) {
    // Contoh penggunaan data member jika ada
    $dataTransaksi[] = $row;
}
if (isset($_POST['kirim_wa']) && isset($_POST['id_transaksi'])) {
    $id_transaksi = (int)$_POST['id_transaksi'];

    // Ambil data transaksi
    $sql_single_transaksi = "SELECT transaksi.*, 
                                    member.nama AS nama_member, 
                                    member.no_tlpn AS no_tlpn_member,
                                    member.expart AS status_member
                             FROM transaksi
                             LEFT JOIN member ON transaksi.id_member = member.id
                             WHERE transaksi.id = $id_transaksi";
    $result_single = $koneksi->query($sql_single_transaksi);
    $transaksi = $result_single->fetch_assoc();

    // Ambil detail transaksi
    $sql_detail = "SELECT * FROM detail_transaksi WHERE transaksi_id = $id_transaksi";
    $result_detail = $koneksi->query($sql_detail);

    // Proses kirim WA
    $token = 'T6uDv9JAjkPqfv8ogS9r';
    $wa = new FonnteWhatsapp($token);

    $target = preg_replace('/[^0-9]/', '', $transaksi['no_tlpn_member']);
    if (substr($target, 0, 1) === '0') {
        $target = '62' . substr($target, 1);
    }

    $nama = $transaksi['nama_member'] ?? 'Customer';
    $status = $transaksi['status_member'] > $now ? 'aktif' : 'non-aktif';
    $pesan  = "Halo *{$nama}*, berikut adalah detail transaksi Anda:\n\n";
    $pesan .= "*Status Member:* {$status}\n";
    $pesan .= "*ID Transaksi:* {$transaksi['id']}\n";
    $pesan .= "*Tanggal:* {$transaksi['tanggal_transaksi']}\n";
    $pesan .= "*Total:* Rp. " . number_format($transaksi['total'], 0, ',', '.') . "\n\n";
    $pesan .= "*Detail Produk:*\n";

    while ($row = $result_detail->fetch_assoc()) {
        $pesan .= "- {$row['nama_produk']} x {$row['jumlah']} (Rp. " . number_format($row['total'], 0, ',', '.') . ")\n";
    }

    $pesan .= "\nTerima kasih telah berbelanja di toko kami 😊";

    $result = $wa->sendMessage($target, $pesan);

    if ($result['status']) {
        echo "<script>alert('Pesan berhasil dikirim ke WhatsApp!');</script>";
    } else {
        echo "<script>alert('Gagal mengirim pesan: " . $result['error'] . "');</script>";
    }
}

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

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        .table-container h2 {
            text-align: left;
            color: var(--primary);
        }

        .add-button {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #f4f4f4;
        }

        .btn-delete {
            background: red;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }

        .btn-edit {
            background: gold;
            color: black;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }

        a {
            text-decoration: none;
            color: inherit;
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
                <img class="profile-picture" src="../uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Profile Image">
            </div>
            <div class="font-medium">
                <h2><?= htmlspecialchars($_SESSION['admin']['nama']); ?></h2>
                <div class="text-sm opacity-70"><?= htmlspecialchars($_SESSION['admin']['role']); ?></div>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 space-y-2">
            <a href="../dashbord.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span class="nav-text ml-3">Dashboard</span>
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
                <a href="../admin/admin.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="nav-text ml-3">Staff</span>
                </a>
                <a href="../kategori/kategori.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <span class="nav-text ml-3">Kategori Obat</span>
                </a>
                <a href="../produk/produk.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2H5a2 2 0 00-2 2v2M7 7h10" />
                    </svg>
                    <span class="nav-text ml-3">Stok Obat</span>
                </a>
            <?php endif; ?>
            <a href="../transaksi/transaksi.php" class="nav-item active flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">Laporan</span>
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
                <h1 class="text-2xl font-semibold text-gray-800">Laporan Apotek</h1>
                <div class="flex items-center space-x-4">
                    <a href="profil.php" class="flex items-center space-x-2">
                        <img src="../uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Foto profil admin apotek dengan jas lab putih" class="w-10 h-10 rounded-full">
                        <span class="font-medium">Admin Apotek</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <main class="flex-1 overflow-y-auto p-6 bg-gray-50">

            <div class="table-container">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold text-gray-700">Laporan</h2>
                    <button id="show-filter" class="add-button" type="button">🔍 Tampilkan Filter</button>
                </div>

                <form id="filter-form" action="laporan.php" method="GET" class="mb-4 hidden flex-wrap items-center gap-4">
                    <label for="tahun" class="text-sm font-medium">Tahun:</label>
                    <select name="tahun" id="tahun" class="border rounded px-2 py-1">
                        <option value="">Semua</option>
                        <?php
                        for ($t = 2020; $t <= date('Y'); $t++) {
                            $selected = ($t === $tahun) ? "selected" : "";
                            echo "<option value='$t' $selected>$t</option>";
                        }
                        ?>
                    </select>

                    <div id="bulan-wrapper" class="gap-4 flex-wrap items-center <?= $tahun ? 'flex' : 'hidden' ?>">
                        <label for="bulan_dari" class="text-sm font-medium">Dari Bulan:</label>
                        <select name="bulan_dari" id="bulan_dari" class="border rounded px-2 py-1">
                            <option value="">Semua</option>
                            <?php
                            foreach ($nama_bulan as $num => $nama) {
                                $selected = ($num === $bulan_dari) ? "selected" : "";
                                echo "<option value='$num' $selected>$nama</option>";
                            }
                            ?>
                        </select>

                        <label for="bulan_sampai" class="text-sm font-medium">Sampai Bulan:</label>
                        <select name="bulan_sampai" id="bulan_sampai" class="border rounded px-2 py-1">
                            <option value="">Semua</option>
                            <?php
                            foreach ($nama_bulan as $num => $nama) {
                                $selected = ($num === $bulan_sampai) ? "selected" : "";
                                echo "<option value='$num' $selected>$nama</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <button type="submit" class="add-button">🖨️ Cetak</button>
                </form>
                <script>
                    document.addEventListener("DOMContentLoaded", function() {
                        const btnShowFilter = document.getElementById('show-filter');
                        const filterForm = document.getElementById('filter-form');
                        const bulanWrapper = document.getElementById('bulan-wrapper');
                        const tahunSelect = document.getElementById('tahun');
                        const bulanDari = document.getElementById('bulan_dari');
                        const bulanSampai = document.getElementById('bulan_sampai');

                        // Inisialisasi animasi Tailwind
                        filterForm.classList.add('transition-all', 'duration-300', 'ease-in-out');
                        bulanWrapper.classList.add('transition-all', 'duration-300', 'ease-in-out');

                        // Toggle tombol tampilkan filter
                        btnShowFilter.addEventListener('click', () => {
                            if (filterForm.classList.contains('hidden')) {
                                filterForm.classList.remove('hidden');
                                filterForm.classList.add('flex');
                                btnShowFilter.innerHTML = '✖ Tutup Filter';
                            } else {
                                filterForm.classList.remove('flex');
                                filterForm.classList.add('hidden');
                                btnShowFilter.innerHTML = '🔍 Tampilkan Filter';
                            }
                        });

                        // Toggle tampilan bulan jika tahun dipilih
                        tahunSelect.addEventListener("change", function() {
                            if (this.value) {
                                bulanWrapper.classList.remove("hidden");
                                bulanWrapper.classList.add("flex");
                            } else {
                                bulanWrapper.classList.remove("flex");
                                bulanWrapper.classList.add("hidden");
                                bulanDari.value = "";
                                bulanSampai.value = "";
                            }
                        });
                    });
                </script>


                <table class="min-w-full table-auto border border-gray-200 text-sm text-gray-700">
                    <thead class="bg-gray-100 text-gray-800 font-semibold">
                        <tr>
                            <th class="px-3 py-2 border">ID Transaksi</th>
                            <th class="px-3 py-2 border">ID Member</th>
                            <th class="px-3 py-2 border">ID Admin</th>
                            <th class="px-3 py-2 border">Metode Pembayaran</th>
                            <th class="px-3 py-2 border">Total</th>
                            <th class="px-3 py-2 border">Diskon</th>
                            <th class="px-3 py-2 border">Uang Tunai</th>
                            <th class="px-3 py-2 border">Kembalian</th>
                            <th class="px-3 py-2 border">Tanggal Transaksi</th>
                            <th class="px-3 py-2 border">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($dataTransaksi)): ?>
                            <?php foreach ($dataTransaksi as $row): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-3 py-2 border">TRX-<?= str_pad($row['id'], 5, "0", STR_PAD_LEFT) ?></td>
                                    <td class="px-3 py-2 border"><?= $row['id_member'] ? htmlspecialchars($row['nama_member']) : 'Guest' ?></td>
                                    <td class="px-3 py-2 border"><?= htmlspecialchars($row['nama_admin']) ?></td>
                                    <td class="px-3 py-2 border"><?= htmlspecialchars($row['metode_pembayaran']) ?></td>
                                    <td class="px-3 py-2 border">Rp. <?= number_format($row['total'], 0, ',', '.') ?></td>
                                    <td class="px-3 py-2 border">Rp. <?= number_format($row['diskon'], 0, ',', '.') ?></td>
                                    <td class="px-3 py-2 border">Rp. <?= number_format($row['uang_masuk'], 0, ',', '.') ?></td>
                                    <td class="px-3 py-2 border">Rp. <?= number_format($row['uang_keluar'], 0, ',', '.') ?></td>
                                    <td class="px-3 py-2 border"><?= htmlspecialchars($row['tanggal_transaksi']) ?></td>
                                    <td class="px-3 py-2 border space-y-1">
                                        <a href="detail_transaksi.php?id=<?= $row['id'] ?>" class="btn-edit block w-full text-center">Detail</a>    
                                        <?php if (!empty($row['nomor_telp'])): ?>
                                            <form method="post" action="" class="mt-1">
                                                <input type="hidden" name="id_transaksi" value="<?= $row['id'] ?>">
                                                <button type="submit" name="kirim_wa" class="bg-green-500 hover:bg-green-600 text-white text-sm px-2 py-1 rounded w-full flex items-center justify-center gap-1">
                                                    <img src="https://img.icons8.com/ios-filled/20/ffffff/whatsapp.png" alt="WA"> WhatsApp
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-gray-500">Tidak ada data transaksi</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php
                // Hitung total halaman
                $total_query = "SELECT COUNT(*) as total FROM transaksi WHERE 1=1";
                if ($bln) $total_query .= " AND MONTH(tanggal_transaksi) = $bln";
                if ($thn) $total_query .= " AND YEAR(tanggal_transaksi) = $thn";

                $total_result = $koneksi->query($total_query);
                $total_row = $total_result->fetch_assoc();
                $total_transaksi = $total_row['total'];
                $total_pages = ceil($total_transaksi / $limit);
                ?>

                <div style="margin-top: 20px; text-align: center;">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?>" style="margin: 0 5px; text-decoration: none; <?= ($i == $page) ? 'font-weight: bold; color: #4CAF50;' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        </main>
    </div>

</body>

</html>