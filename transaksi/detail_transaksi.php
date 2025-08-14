<?php
// filepath: /var/www/local/kasir/transaksi/detail_transaksi.php
include '../koneksi.php';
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

// Ambil ID transaksi dari URL
$id_transaksi = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data transaksi
$sql_transaksi = "SELECT transaksi.*, 
                         member.nama AS nama_member, 
                         member.no_tlpn AS no_tlpn_member,
                         member.expart AS statusMember
                  FROM transaksi 
                  LEFT JOIN member ON transaksi.id_member = member.id 
                  WHERE transaksi.id = $id_transaksi";
$result_transaksi = $koneksi->query($sql_transaksi);
$transaksi = $result_transaksi->fetch_assoc();

// Hitung Subtotal dan Pajak
$diskon = intval($transaksi['diskon']);
$total = intval($transaksi['total']);

$totalTanpaDiskon = $total + $diskon; // sebelum diskon dan pajak
$totalTanpaPajak = round($totalTanpaDiskon / 1.02); // karena total akhir sudah termasuk pajak 2%
$pajak = $totalTanpaDiskon - $totalTanpaPajak;

// Ambil detail produk dari transaksi
$sql_detail = "SELECT * FROM detail_transaksi WHERE transaksi_id = $id_transaksi";
$result_detail = $koneksi->query($sql_detail);

$detailTransaksi = []; // inisialisasi agar tidak error jika kosong
while ($row = $result_detail->fetch_assoc()) {
    $detailTransaksi[] = $row;
}

// Kirim WA
if (isset($_POST['kirim_wa'])) {
    $token = 'T6uDv9JAjkPqfv8ogS9r';
    $wa = new FonnteWhatsapp($token);

    $target = preg_replace('/[^0-9]/', '', $transaksi['no_tlpn_member']);
    if (substr($target, 0, 1) === '0') {
        $target = '62' . substr($target, 1);
    }

    $nama = $transaksi['nama_member'] ?? 'Customer';
    $status = $transaksi['statusMember'] > $now ? 'aktif' : 'non-aktif';

    $pesan  = "Halo *{$nama}*, berikut adalah detail transaksi Anda:\n\n";
    $pesan .= "*Status Member:* {$status}\n";
    $pesan .= "*ID Transaksi:* {$transaksi['id']}\n";
    $pesan .= "*Tanggal:* {$transaksi['tanggal_transaksi']}\n";
    $pesan .= "*Total:* Rp. " . number_format($transaksi['total'], 0, ',', '.') . "\n\n";
    $pesan .= "*Detail Produk:*\n";

    $result_detail->data_seek(0); // reset pointer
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

        @media print {
            body {
                margin: 0;
                padding: 0;
                background: #fff;
            }

            /* Sembunyikan semua elemen selain struk */
            body * {
                visibility: hidden;
            }

            #struk-area,
            #struk-area * {
                visibility: visible;
            }

            #struk-area {
                position: absolute;
                left: 35%;
                top: 0;
                width: 80mm;
                font-size: 12px;
                line-height: 1.4;
            }

            /* Hilangkan tombol, sidebar, dan navigasi */
            button,
            form,
            .sidebar,
            nav,
            header,
            footer {
                display: none !important;
            }

            /* Set ukuran kertas thermal */
            @page {
                margin: 0;
                size: 80mm auto;
            }
        }
    </style>
</head>

<body class="flex h-screen bg-gray-100">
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
            <a href="admin.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">Staff</span>
            </a>
            <a href="../member/member.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span class="nav-text ml-3">Member</span>
            </a>
            <a href="../kategori/kategori.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span class="nav-text ml-3">Kategori Obat</span>
            </a>
            <a href="../produk/produk.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2H5a2 2 0 01-2-2v2m0 0h10" />
                </svg>
                <span class="nav-text ml-3">Stok Obat</span>
            </a>
            <a href="../transaksi/transaksi.php" class="nav-item active flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">Transaksi</span>
            </a>
            <a href="../dashbord.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span class="nav-text ml-3">Dashboard</span>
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
    <div class="flex-1 flex flex-row gap-6 p-8 overflow-y-auto">
        <!-- LEFT: Detail Transaksi -->
        <div class="flex-1 min-w-0">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Detail Transaksi</h1>

            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-semibold text-primary mb-4">Informasi Transaksi</h2>
                <div class="space-y-2 text-gray-700">
                    <p><strong>ID Transaksi:</strong> TRX-<?= str_pad((string)($transaksi['id'] ?? 0), 5, "0", STR_PAD_LEFT) ?></p>
                    <p><strong>Tanggal Transaksi:</strong> <?= $transaksi['tanggal_transaksi']; ?></p>
                    <p><strong>Nama Member:</strong> <?= $transaksi['nama_member'] ?? 'Guest'; ?></p>
                    <p><strong>No Tlpn:</strong> <?= $transaksi['no_tlpn_member'] ?? '-'; ?></p>
                    <p><strong>Metode Pembayaran:</strong> <?= $transaksi['metode_pembayaran']; ?></p>
                    <p><strong>Subtotal:</strong> Rp. <?= number_format($totalTanpaPajak, 0, ',', '.'); ?></p>
                    <p><strong>Diskon:</strong> Rp. <?= number_format($transaksi['diskon'], 0, ',', '.'); ?></p>
                    <p><strong>Pajak (2%):</strong> Rp. <?= number_format($pajak, 0, ',', '.'); ?></p>
                    <hr class="my-2">
                    <p class="text-lg font-semibold"><strong>Total:</strong> <span class="text-green-600">Rp. <?= number_format($transaksi['total'], 0, ',', '.'); ?></span></p>
                    <p><strong>Uang Tunai:</strong> Rp. <?= number_format($transaksi['uang_masuk'], 0, ',', '.'); ?></p>
                    <p><strong>Uang Kembalian:</strong> Rp. <?= number_format($transaksi['uang_keluar'], 0, ',', '.'); ?></p>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-semibold text-primary mb-4">Detail Produk</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-100 text-gray-700">
                            <tr>
                                <th class="px-4 py-2 text-left font-medium">Nama Produk</th>
                                <th class="px-4 py-2 text-left font-medium">Harga</th>
                                <th class="px-4 py-2 text-left font-medium">Jumlah</th>
                                <th class="px-4 py-2 text-left font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($detailTransaksi as $row): ?>
                                <tr>
                                    <td class="px-4 py-2"><?= $row['nama_produk']; ?></td>
                                    <td class="px-4 py-2">Rp. <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                                    <td class="px-4 py-2"><?= $row['jumlah']; ?></td>
                                    <td class="px-4 py-2">Rp. <?= number_format($row['total'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap gap-4">
                <button type="button" onclick="window.location.href='transaksi.php'" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 transition">
                    🔙 Kembali
                </button>

                <?php if (!empty($transaksi['no_tlpn_member'])): ?>
                    <form method="post">
                        <button type="submit" name="kirim_wa" class="bg-green-500 flex items-center gap-2 text-white px-4 py-2 rounded hover:bg-green-600 transition">
                            <img src="https://img.icons8.com/ios-filled/20/ffffff/whatsapp.png" alt="WA"> Kirim via WhatsApp
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Struk -->
        <div class="w-full max-w-xs bg-white rounded-lg shadow-md p-6 h-fit print:border print:shadow-none print:mt-0" id="struk-area">
            <div class="text-center mb-4">
                <h2 class="text-lg font-bold">APOTEK SEHAT</h2>
                <div class="text-xs text-gray-500">Jl. Contoh Alamat No. 123, Kota</div>
                <div class="text-xs text-gray-500">Telp: 0812-3456-7890</div>
            </div>
            <hr class="mb-2">
            <div class="text-xs mb-2">
                <div>ID: <span>TRX-<?= str_pad($transaksi['id'], 5, "0", STR_PAD_LEFT) ?></span></div>
                <div>Tanggal: <span><?= $transaksi['tanggal_transaksi']; ?></span></div>
                <div>Kasir: <span><?= htmlspecialchars($_SESSION['admin']['nama']); ?></span></div>
                <?php if ($transaksi['nama_member']): ?>
                    <div>Member: <span><?= $transaksi['nama_member']; ?></span></div>
                <?php endif; ?>
            </div>
            <hr class="mb-2">
            <div class="text-xs mb-2">
                <?php foreach ($detailTransaksi as $row): ?>
                    <div>
                        <?= $row['nama_produk']; ?> x<?= $row['jumlah']; ?> - Rp<?= number_format($row['total'], 0, ',', '.'); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <hr class="mb-2">
            <div class="flex justify-between text-xs">
                <span>Subtotal</span>
                <span>Rp<?= number_format($totalTanpaPajak, 0, ',', '.'); ?></span>
            </div>
            <div class="flex justify-between text-xs">
                <span>Diskon</span>
                <span>Rp<?= number_format($transaksi['diskon'], 0, ',', '.'); ?></span>
            </div>
            <div class="flex justify-between text-xs">
                <span>Pajak (2%)</span>
                <span>Rp<?= number_format($pajak, 0, ',', '.'); ?></span>
            </div>
            <div class="flex justify-between text-xs font-bold border-t mt-2 pt-1">
                <span>Total</span>
                <span>Rp<?= number_format($transaksi['total'], 0, ',', '.'); ?></span>
            </div>
            <div class="flex justify-between text-xs">
                <span>Uang Tunai</span>
                <span>Rp<?= number_format($transaksi['uang_masuk'], 0, ',', '.'); ?></span>
            </div>
            <div class="flex justify-between text-xs">
                <span>Kembalian</span>
                <span>Rp<?= number_format($transaksi['uang_keluar'], 0, ',', '.'); ?></span>
            </div>
            <hr class="my-2">
            <div class="flex justify-center my-2">
                <img src="https://api.qrserver.com/v1/create-qr-code/?data=<?= urlencode('https://kasirprint.local/receipt/' . $transaksi['id']) ?>&size=200x200" alt="QR Code"><br>
            </div>
            <div class="text-center text-xs">Terima kasih atas kunjungan Anda!</div>
            <div class="text-center text-xs mt-1">Semoga lekas sehat 😊</div>
            <button onclick="printStruk()" class="mt-4 w-full bg-blue-500 hover:bg-blue-600 text-white py-2 rounded text-sm print:hidden">🖨️ Print Struk</button>
        </div>
    </div>
    <script>
        function printStruk() {
            let printContents = document.getElementById('struk-area').innerHTML;
            let originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }

        function printStruk() {
            window.print();
        }
    </script>
</body>

</html>