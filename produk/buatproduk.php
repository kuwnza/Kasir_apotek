<?php
include "../koneksi.php";

session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../login/login.php");
    exit();
}

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Ambil semua kategori dari database
$kategoriList = [];
$kategoriQuery = $koneksi->query("SELECT * FROM kategori");
while ($row = $kategoriQuery->fetch_assoc()) {
    $kategoriList[] = $row;
}

// Proses form submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $barcode     = $_POST["barcode"];
    $nama        = $_POST["nama"];
    $harga       = $_POST["harga"];
    $stok        = $_POST["stok"];
    $kategori_id = $_POST["kategori_id"];
    $modal       = $_POST["modal"];
    $expired     = $_POST["expired"];
    $gambar      = "";

    // Generate barcode if not provided
    if (empty($barcode)) {
        $barcode = uniqid();
    }

    // Upload gambar (tidak berubah)
    if (isset($_FILES["gambar"]) && $_FILES["gambar"]["error"] == 0) {
        $namaFile = $_FILES["gambar"]["name"];
        $tmpName = $_FILES["gambar"]["tmp_name"];
        $ext = pathinfo($namaFile, PATHINFO_EXTENSION);
        $namaBaru = uniqid() . '.' . $ext;
        $tujuan = "../uploads/" . $namaBaru;

        if (move_uploaded_file($tmpName, $tujuan)) {
            $gambar = $namaBaru;
        } else {
            echo "<script>alert('Gagal upload gambar');</script>";
            exit;
        }
    }

    // Cek apakah barcode sudah ada
    $cek = $koneksi->prepare("SELECT stok FROM produk WHERE barcode = ?");
    $cek->bind_param("s", $barcode);
    $cek->execute();
    $cek->store_result();

    if ($cek->num_rows > 0) {
        // Barcode sudah ada → update stok
        $cek->bind_result($stokLama);
        $cek->fetch();
        $stokBaru = $stokLama + $stok;

        $update = $koneksi->prepare("UPDATE produk SET stok = ? WHERE barcode = ?");
        $update->bind_param("is", $stokBaru, $barcode);
        if ($update->execute()) {
            echo "<script>alert('Stok produk berhasil diperbarui!'); window.location.href='produk.php';</script>";
        } else {
            echo "<script>alert('Gagal memperbarui stok: " . $update->error . "'); history.back();</script>";
        }
        $update->close();
        return;
    } else {
        // Barcode belum ada → insert produk baru
        $sql = "INSERT INTO produk (barcode, nama, kategori_id, stok, harga, modal, expired, gambar)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("ssiiddss", $barcode, $nama, $kategori_id, $stok, $harga, $modal, $expired, $gambar);

        if ($stmt->execute()) {
            echo "<script>alert('Produk baru berhasil ditambahkan!'); window.location.href='produk.php';</script>";
        } else {
            echo "<script>alert('Gagal menambahkan produk: " . $stmt->error . "'); history.back();</script>";
        }
        $stmt->close();
    }
    $cek->close();


    // Simpan ke database
    $sql = "INSERT INTO produk (barcode, nama, kategori_id, stok, harga, modal, expired, gambar)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ssiiddss", $barcode, $nama, $kategori_id, $stok, $harga, $modal, $expired, $gambar);

    if ($stmt->execute()) {
        echo "<script>alert('Produk berhasil ditambahkan!'); window.location.href='produk.php';</script>";
    } else {
        echo "<script>alert('Gagal menambahkan produk: " . $stmt->error . "'); history.back();</script>";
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

        .form-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            text-align: left;
            max-width: 800px;
            margin: auto;
        }

        .form-group {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .form-group label {
            flex: 1;
            margin-right: 10px;
        }

        .form-group input {
            flex: 2;
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        .btn.back {
            background: gray;
            color: white;
        }

        .btn.submit {
            background: #4CAF50;
            color: white;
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
            <a href="../admin/admin.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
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
            <a href="../produk/produk.php" class="nav-item active flex items-center px-4 py-3 rounded-lg text-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2H5a2 2 0 01-2-2v2m0 0h10" />
                </svg>
                <span class="nav-text ml-3">Stok Obat</span>
            </a>
            <a href="../transaksi/transaksi.php" class="nav-item flex items-center px-4 py-3 rounded-lg text-white">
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
            <a href="../login/logout.php" class="flex items-center px-4 py-3 rounded-lg text-white bg-red-500 hover:bg-red-600 transition">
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
                    <a href="../profil.php" class="flex items-center space-x-2">
                        <img src="../uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Foto profil admin apotek dengan jas lab putih" class="w-10 h-10 rounded-full">
                        <span class="font-medium">Admin Apotek</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <main class="flex-1 overflow-y-auto p-6 bg-gray-100">
            <div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-md">
                <h2 class="text-2xl font-bold mb-6">Tambah Admin</h2>
                <form method="POST" action="" enctype="multipart/form-data" class="space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">barcode</label>
                        <input type="text" name="barcode" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nama</label>
                        <input type="text" name="nama" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Modal</label>
                        <input type="number" name="modal" step="0.01" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm
                            focus:outline-none focus:ring-2 focus:ring-teal-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Harga</label>
                        <input type="number" name="harga" step="0.01" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Stok</label>
                        <input type="number" name="stok" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Kategori</label>
                        <select name="kategori_id" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategoriList as $kat): ?>
                                <option value="<?= htmlspecialchars($kat['id']) ?>">
                                    <?= htmlspecialchars($kat['kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Foto Profil</label>
                        <input type="file" name="gambar" accept="image/*" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md file:bg-violet-500 file:text-white file:font-medium file:px-4 file:py-2 file:rounded file:border-none file:cursor-pointer" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Expired</label>
                        <input type="date" name="expired" required
                            class="mt-1 w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm
                            focus:outline-none focus:ring-2 focus:ring-teal-500" />
                    </div>

                    <div class="flex justify-between mt-6">
                        <button type="button" onclick="window.location.href='produk.php'"
                            class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 transition">Kembali</button>
                        <button type="submit"
                            class="px-4 py-2 bg-teal-600 text-white rounded-md hover:bg-teal-700 transition">Tambah</button>
                    </div>
                </form>
            </div>
        </main>


    </div>
    <?php
    if (isset($_FILES['gambar'])) {
        $err = $_FILES['gambar']['error'];
        if ($err !== UPLOAD_ERR_OK) {
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                echo "<script>alert('Ukuran file gambar terlalu besar! Maksimal 2MB.');</script>";
            } elseif ($err === UPLOAD_ERR_NO_FILE) {
                echo "<script>alert('Gambar wajib diunggah!');</script>";
            } else {
                echo "<script>alert('Terjadi kesalahan upload gambar. Error code: $err');</script>";
            }
            exit;
        }
    }
    ?>
</body>

</html>