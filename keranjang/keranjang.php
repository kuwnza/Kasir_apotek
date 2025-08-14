<?php
include '../koneksi.php';

session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../login/login.php");
    exit();
}

date_default_timezone_set('Asia/Jakarta');

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

if (isset($_SESSION['pesan_error'])) {
    echo '<script>alert("' . $_SESSION['pesan_error'] . '");</script>';
    unset($_SESSION['pesan_error']);
}

// Ambil data produk dari database
$query = "SELECT * FROM produk";
$result = $koneksi->query($query);

// Proses tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['produk_id'])) {
    $produk_id = $_POST['produk_id'];
    $jumlah = 1;

    // Periksa apakah produk sudah ada di keranjang
    $cekKeranjang = $koneksi->query("SELECT * FROM keranjang WHERE produk_id = $produk_id");
    if ($cekKeranjang->num_rows > 0) {
        $koneksi->query("UPDATE keranjang SET jumlah = jumlah + $jumlah, created_at = NOW() WHERE produk_id = $produk_id");
    } else {
        $koneksi->query("INSERT INTO keranjang (produk_id, jumlah, created_at) VALUES ($produk_id, $jumlah, NOW())");
    }

    // Kurangi stok produk
    $koneksi->query("UPDATE produk SET stok = stok - $jumlah WHERE id = $produk_id");

    echo '<script>alert("Produk berhasil ditambahkan ke keranjang!"); window.location.href="keranjang.php";</script>';
}

if (isset($_GET['barcode'])) {
    $barcode = $_GET['barcode'];
    $query = "SELECT * FROM produk WHERE barcode = '$barcode'";
    $result = $koneksi->query($query);

    if ($result->num_rows == 0) {
        echo '<script>alert("Produk tidak ditemukan!");</script>';
    }

    // masukan ke keranjang
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if ($row['stok'] <= 0) {
            echo '<script>alert("Stok produk ini habis!"); window.location.href="keranjang.php";</script>';
            exit();
        }

        $produk_id = $row['id'];
        $jumlah = 1;

        // Periksa apakah produk sudah ada di keranjang
        $cekKeranjang = $koneksi->query("SELECT * FROM keranjang WHERE produk_id = $produk_id");
        if ($cekKeranjang->num_rows > 0) {
            $koneksi->query("UPDATE keranjang SET jumlah = jumlah + $jumlah WHERE produk_id = $produk_id");
        } else {
            $koneksi->query("INSERT INTO keranjang (produk_id, jumlah) VALUES ($produk_id, $jumlah)");
        }

        // Kurangi stok produk
        $koneksi->query("UPDATE produk SET stok = stok - $jumlah WHERE id = $produk_id");

        echo '<script>alert("Produk berhasil ditambahkan ke keranjang!"); window.location.href="keranjang.php";</script>';
    }
}

// Ambil data keranjang beserta produk
$keranjangResult = $koneksi->query("
        SELECT k.*, p.nama, p.harga, p.gambar 
        FROM keranjang k 
        JOIN produk p ON k.produk_id = p.id
    ");

// Hitung subtotal, pajak, total
$subtotal = 0;
$keranjangItems = [];
while ($item = $keranjangResult->fetch_assoc()) {
    $item['total_harga'] = $item['jumlah'] * $item['harga'];
    $subtotal += $item['total_harga'];
    $keranjangItems[] = $item;
}
$pajak = $subtotal * 0.11; // Pajak 11%
$total = $subtotal + $pajak;
$potongan_poin = 0; // Default, bisa diisi jika member pakai poin
$kembalian = 0; // Default, akan dihitung di JS

// Ambil data kategori
$kategoriResult = $koneksi->query("SELECT * FROM kategori");

// Ambil kategori yang dipilih
$kategoriDipilih = isset($_GET['kategori']) ? intval($_GET['kategori']) : 0;

// Query produk sesuai kategori
if ($kategoriDipilih > 0) {
    $query = "SELECT * FROM produk WHERE kategori_id = $kategoriDipilih";
} else {
    $query = "SELECT * FROM produk";
}
$result = $koneksi->query($query);

// Kembalikan stok jika ada produk di keranjang lebih dari 5 menit
$expiredKeranjang = $koneksi->query("SELECT * FROM keranjang WHERE TIMESTAMPDIFF(MINUTE, created_at, NOW()) >= 5");
while ($row = $expiredKeranjang->fetch_assoc()) {
    // Kembalikan stok ke produk
    $koneksi->query("UPDATE produk SET stok = stok + {$row['jumlah']} WHERE id = {$row['produk_id']}");
    // Hapus dari keranjang
    $koneksi->query("DELETE FROM keranjang WHERE id = {$row['id']}");
}

if ($expiredKeranjang->num_rows > 0) {
    $_SESSION['pesan_error'] = "Keranjang kadaluarsa, stok produk telah dikembalikan.";
    header("Location: keranjang.php");
    exit();
}

// Ambil waktu paling awal dari keranjang (created_at terlama)
$waktuAwalKeranjang = null;
if (count($keranjangItems) > 0) {
    $waktuAwalKeranjang = min(array_map(function ($item) {
        return strtotime($item['created_at']);
    }, $keranjangItems));
    $expiredAtKeranjang = $waktuAwalKeranjang + 300; // 5 menit = 300 detik
    $now = time();
    $sisaDetikKeranjang = max(0, $expiredAtKeranjang - $now);

    // Jika sudah lebih dari 5 menit, hapus semua isi keranjang dan kembalikan stok
    if ($now >= $expiredAtKeranjang) {
        foreach ($keranjangItems as $item) {
            $koneksi->query("UPDATE produk SET stok = stok + {$item['jumlah']} WHERE id = {$item['produk_id']}");
        }
        $koneksi->query("DELETE FROM keranjang");
        $_SESSION['pesan_error'] = "Keranjang kadaluarsa, stok produk telah dikembalikan.";
        header("Location: keranjang.php");
        exit();
    }
} else {
    $sisaDetikKeranjang = 0;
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
        <a href="../profil.php">
            <div href="profil.php" class="p-6 flex items-center space-x-4">
                <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center">
                    <img class="profile-picture" src="../uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Profile Image">
                </div>
                <div class="font-medium">
                    <h2><?= htmlspecialchars($_SESSION['admin']['nama']); ?></h2>
                    <div class="text-sm opacity-70"><?= htmlspecialchars($_SESSION['admin']['role']); ?></div>
                </div>
            </div>
        </a>

        <!-- Navigation Menu -->
        <nav class="flex-1 px-4 space-y-2">
            <a href="../dashbord.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span class="nav-text ml-3">Dashboard</span>
            </a>
            <a href="../member/member.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span class="nav-text ml-3">Member</span>
            </a>
            <a href="keranjang.php" class="nav-item active flex items-center px-4 py-3 rounded-lg text-white hover:bg-blue-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0  11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">Keranjang</span>
            </a>
            <a href="../transaksi/transaksi.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span class="nav-text ml-3">Transaksi</span>
            </a>
        </nav>


        <!-- Logout -->
        <div class="p-4">
            <a href="../login/logout.php" class="flex items-center px-4 py-3 rounded-lg text-white bg-red-500 hover:bg-red-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="nav-text ml-3">Keluar</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex flex-1 overflow-hidden">
        <!-- Main -->
        <div class="flex-1 bg-gray-100 p-6 overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h1 class="text-2xl font-semibold">Pilih Kategori</h1>
                <form method="GET" class="w-1/3">
                    <input type="text" name="barcode" placeholder="Cari item menu" class="w-full px-4 py-2 border rounded">
                </form>
            </div>

            <!-- Kategori Dinamis -->
            <div class="grid grid-cols-6 gap-4 mb-6">
                <?php while ($kat = $kategoriResult->fetch_assoc()): ?>
                    <a href="?kategori=<?= $kat['id'] ?>" class="bg-blue-100 border border-blue-300 p-4 rounded-xl text-center cursor-pointer hover:bg-blue-200 flex flex-col items-center <?= ($kategoriDipilih == $kat['id']) ? 'ring-2 ring-blue-400' : '' ?>">
                        <img src="../uploads/<?= htmlspecialchars($kat['gambar']) ?>" alt="<?= htmlspecialchars($kat['kategori']) ?>" class="w-10 h-10 object-cover rounded-full mb-2">
                        <div class="font-medium"><?= htmlspecialchars($kat['kategori']) ?></div>
                    </a>
                <?php endwhile; ?>
            </div>

            <!-- Produk -->
            <div class="grid grid-cols-4 gap-6">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="bg-white p-4 rounded-xl shadow hover:shadow-lg transition">
                        <img src="../uploads/<?php echo htmlspecialchars($row['gambar']); ?>" class="w-full h-32 object-contain mb-4">
                        <div class="mb-1 text-sm">
                            <?php if ($row['stok'] > 0): ?>
                                <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-medium">Ready</span>
                            <?php else: ?>
                                <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs font-medium">Habis</span>
                            <?php endif; ?>
                        </div>

                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($row['nama']); ?></h3>
                        <p class="text-red-500 font-bold text-sm mb-2">Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?>/porsi</p>
                        <p><?php echo number_format($row['stok']); ?> Stok</p>
                        <?php if ($row['stok'] > 0): ?>
                            <!-- Tombol Add to Cart -->
                            <?php
                            $expired = (strtotime($row['expired']) < time());
                            ?>
                            <form method="POST" action="">
                                <input type="hidden" name="produk_id" value="<?php echo $row['id']; ?>">
                                <button
                                    type="submit"
                                    class="w-full px-3 py-2 rounded-lg font-semibold transition 
                                    <?= $expired
                                    ? 'bg-red-100 hover:bg-red-200 text-red-700 cursor-not-allowed'
                                    : 'bg-blue-100 hover:bg-blue-200 text-blue-700' ?>"
                                    <?php if ($expired) echo 'disabled'; ?>>
                                    <?= $expired ? 'Expired' : '+ Add to Cart' ?>
                                </button>
                            </form>

                        <?php else: ?>
                            <div class="text-center text-gray-400 text-sm">Stok Habis</div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Keranjang -->
        <div class="w-[350px] bg-white border-l p-4 overflow-y-auto">
            <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                Keranjang
            </h2>
            <?php if (count($keranjangItems) > 0): ?>
                <div class="mb-2 text-center">
                    <span class="inline-block bg-yellow-100 text-yellow-800 px-3 py-1 rounded font-semibold">
                        <span id="keranjang-countdown" data-seconds="<?= $sisaDetikKeranjang ?>"></span>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (count($keranjangItems) === 0): ?>
                <div class="text-gray-400 text-center py-10">Keranjang kosong</div>
            <?php else: ?>
                <div class="space-y-4 mb-8">
                    <?php foreach ($keranjangItems as $item): ?>
                        <div class="flex items-center bg-gray-50 rounded-xl p-3 shadow-sm">
                            <img src="../uploads/<?php echo htmlspecialchars($item['gambar']); ?>" class="w-14 h-14 rounded object-cover border">
                            <div class="flex-1 ml-3">
                                <div class="font-semibold text-sm text-gray-800"><?php echo htmlspecialchars($item['nama']); ?></div>
                                <div class="text-xs text-red-500 font-bold mb-1">Rp<?php echo number_format($item['harga'], 0, ',', '.'); ?>/porsi</div>
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="keranjang_kurang.php" class="inline">
                                        <input type="hidden" name="id" value="<?php echo $item['produk_id']; ?>">
                                        <button type="submit" class="bg-blue-200 px-2 rounded font-bold text-lg">-</button>
                                    </form>
                                    <span class="px-2"><?php echo $item['jumlah']; ?></span>
                                    <form method="POST" action="keranjang_tambah.php" class="inline">
                                        <input type="hidden" name="id" value="<?php echo $item['produk_id']; ?>">
                                        <button type="submit" class="bg-blue-200 px-2 rounded font-bold text-lg">+</button>
                                    </form>
                                </div>
                            </div>
                            <form method="POST" action="keranjang_hapus.php" class="ml-2">
                                <input type="hidden" name="id" value="<?php echo $item['produk_id']; ?>">
                                <button type="submit" class="bg-red-400 text-white px-2 py-1 rounded hover:bg-red-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Perhitungan
            <?php
            // Perhitungan PHP
            $subtotal = 0;
            foreach ($keranjangItems as $item) {
                $subtotal += $item['jumlah'] * $item['harga'];
            }
            $pajak = $subtotal * 0.11; // Pajak 11%
            $total = $subtotal + $pajak;
            $potongan_poin = 0; // Default, bisa diisi jika member pakai poin
            $kembalian = 0; // Default, akan dihitung di JS
            ?> -->
            <!-- Form Pencarian Member -->
            <div class="bg-gray-50 p-3 rounded-xl mb-4 shadow-sm">
                <form action="" method="GET" class="flex gap-2">
                    <input type="text" name="no_tlpn" placeholder="Masukkan No. Telepon Member"
                        value="<?= isset($_GET['no_tlpn']) ? htmlspecialchars($_GET['no_tlpn']) : '' ?>"
                        class="w-full pr-10 border rounded-lg px-3 py-2" required>
                    <button type="submit" class="bg-blue-400 hover:bg-blue-500 text-white px-4 rounded-lg flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1110.65 6.65a7.5 7.5 0 016 6z" />
                        </svg>
                    </button>
                </form>

                <?php
                if (isset($_GET['no_tlpn']) && $_GET['no_tlpn'] !== '') {
                    $telp = $koneksi->real_escape_string($_GET['no_tlpn']);
                    $cekMember = $koneksi->query("SELECT * FROM member WHERE no_tlpn LIKE '%$telp%' LIMIT 1");

                    if ($cekMember && $cekMember->num_rows > 0) {
                        $member = $cekMember->fetch_assoc();
                        echo '<div class="mt-3 p-2 bg-green-100 text-green-700 rounded-lg">';
                        echo '<div class="font-bold">Member Ditemukan</div>';
                        echo '<div>Nama: ' . htmlspecialchars($member['nama']) . '</div>';
                        echo '<div>No.Telepon: ' . htmlspecialchars($member['no_tlpn']) . '</div>';
                        echo '<div>Poin: <span id="poin_member">' . htmlspecialchars($member['point']) . '</span></div>';
                        echo '</div>';
                        // Checkbox gunakan poin
                        echo '<div class="mt-2"><label><input type="checkbox" id="gunakan_poin" data-poin="' . intval($member['point']) . '"> Gunakan Poin</label></div>';
                    } else {
                        echo '<div class="mt-3 p-2 bg-red-100 text-red-700 rounded-lg">Member tidak ditemukan</div>';
                    }
                }
                ?>
            </div>

            <!-- Input Uang Tunai -->
            <div class="bg-gray-50 p-3 rounded-xl mb-4 shadow-sm">
                <input
                    type="text"
                    id="uang"
                    name="uang"
                    placeholder="Masukkan Nominal Uang"
                    class="w-full pr-10 border rounded-lg px-3 py-2"
                    min="0"
                    required />
            </div>

            <!-- Rincian Perhitungan -->
            <div class="bg-white rounded-xl border mt-4 p-4 space-y-2 text-sm shadow">
                <div class="flex justify-between">
                    <span>Sub Total</span>
                    <span id="subtotal_text">Rp<?= number_format($subtotal, 0, ',', '.') ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Pajak (11%)</span>
                    <span id="pajak_text">Rp<?= number_format($pajak, 0, ',', '.') ?></span>
                </div>
                <div class="flex justify-between">
                    <span>Potongan Poin</span>
                    <span id="potongan_poin_text">Rp0</span>
                </div>
                <div class="flex justify-between font-bold text-lg pt-2 border-t">
                    <span>Total</span>
                    <span id="total_text">Rp<?= number_format($total, 0, ',', '.') ?></span>
                </div>
                <div class="flex justify-between font-bold text-lg pt-2 border-t">
                    <span>Uang Tunai</span>
                    <span id="uang_tunai_text">Rp0</span>
                </div>
                <div class="flex justify-between">
                    <span>Kembalian</span>
                    <span id="kembalian_text">Rp0</span>
                </div>
            </div>

            <div class="mt-6">
                <form action="bayar.php<?php if (isset($_GET['no_tlpn'])) echo '?no_tlpn=' . urlencode($_GET['no_tlpn']); ?>" method="POST" onsubmit="return cekUangCukup();">
                    <input type="hidden" name="uang" id="uang_hidden">
                    <input type="hidden" name="gunakan_poin" id="gunakan_poin_input" value="0">
                    <button type="submit" class="w-full bg-blue-400 hover:bg-blue-500 text-white font-semibold py-3 rounded-lg shadow text-lg">
                        Bayar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const subtotal = <?= $subtotal ?>;
        const pajakPersen = 0.11;
        let potonganPoin = 0;
        let total = subtotal + (subtotal * pajakPersen);

        function updatePerhitungan() {
            // Pajak
            const pajak = subtotal * pajakPersen;
            document.getElementById('pajak_text').innerText = 'Rp' + pajak.toLocaleString('id-ID');

            // Potongan poin
            potonganPoin = 0;
            if (document.getElementById('gunakan_poin') && document.getElementById('gunakan_poin').checked) {
                const poin = parseInt(document.getElementById('gunakan_poin').dataset.poin || '0');
                potonganPoin = poin * 10; // 1 poin = Rp10
            }
            document.getElementById('potongan_poin_text').innerText = 'Rp' + potonganPoin.toLocaleString('id-ID');

            // Total
            total = subtotal + pajak - potonganPoin;
            if (total < 0) total = 0;
            document.getElementById('total_text').innerText = 'Rp' + total.toLocaleString('id-ID');

            // Uang tunai
            const uang = parseInt(document.getElementById('uang').value) || 0;
            document.getElementById('uang_tunai_text').innerText = 'Rp' + uang.toLocaleString('id-ID');

            // Kembalian
            const kembalian = uang - total;
            document.getElementById('kembalian_text').innerText = 'Rp' + (kembalian > 0 ? kembalian.toLocaleString('id-ID') : 0);

            // Hidden input untuk submit
            document.getElementById('uang_hidden').value = uang;
            document.getElementById('gunakan_poin_input').value = (document.getElementById('gunakan_poin') && document.getElementById('gunakan_poin').checked) ? 1 : 0;
        }

        // Event listeners
        document.getElementById('uang').addEventListener('input', updatePerhitungan);
        if (document.getElementById('gunakan_poin')) {
            document.getElementById('gunakan_poin').addEventListener('change', updatePerhitungan);
        }

        // Cek uang cukup sebelum submit
        function cekUangCukup() {
            if ((parseInt(document.getElementById('uang').value) || 0) < total) {
                alert('Nominal uang tunai kurang dari total pembayaran!');
                return false;
            }
            return true;
        }

        // Inisialisasi awal
        updatePerhitungan();
    </script>

    <script src="../html5-qrcode.min.js"></script>
    <script>
        new Html5QrcodeScanner(
            "qr-reader", {
                fps: 10,
                qrbox: 250,
                rememberLastUsedCamera: true,
                disableFlip: false
            },
            /* verbose= */
            false
        ).render(onScanSuccess, onScanError);

        function onScanSuccess(decodedText, decodedResult) {
            document.getElementById('barcode').value = decodedText;
            document.getElementById('searchBarcode').submit();
        }

        function onScanError(errorMessage) {
            // Handle scan error
        }
    </script>

    <script>
        let scannerVisible = false;
        let qrScanner = null;

        function toggleScanner() {
            const readerDiv = document.getElementById('qr-reader');
            if (!scannerVisible) {
                readerDiv.style.display = 'block';
                if (!qrScanner) {
                    qrScanner = new Html5QrcodeScanner(
                        "qr-reader", {
                            fps: 10,
                            qrbox: 250,
                            rememberLastUsedCamera: true,
                            disableFlip: false
                        },
                        false
                    );
                    qrScanner.render(onScanSuccess, onScanError);
                }
            } else {
                readerDiv.style.display = 'none';
                readerDiv.innerHTML = ''; // Hapus scanner
                qrScanner.clear(); // Stop scanner
                qrScanner = null;
            }
            scannerVisible = !scannerVisible;
        }

        function onScanSuccess(decodedText, decodedResult) {
            document.getElementById('barcode').value = decodedText;
            document.getElementById('searchBarcode').submit();
        }

        function onScanError(errorMessage) {
            // Error handling (optional)
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var span = document.getElementById('keranjang-countdown');
            if (span) {
                let seconds = parseInt(span.dataset.seconds);

                function updateCountdown() {
                    if (seconds <= 0) {
                        span.innerText = "Waktu keranjang habis, stok akan dikembalikan!";
                        span.classList.add('text-red-500');
                        return;
                    }
                    let m = Math.floor(seconds / 60);
                    let s = seconds % 60;
                    span.innerText = "Sisa waktu keranjang: " + m + "m " + s + "d";
                    seconds--;
                    setTimeout(updateCountdown, 1000);
                }
                updateCountdown();
            }
        });
    </script>

</body>

</html>