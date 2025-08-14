<?php
include '../koneksi.php';
session_start();

if (isset($_POST['id'])) {
    $produk_id = intval($_POST['id']);

    // Cek stok produk
    $stokData = $koneksi->query("SELECT stok FROM produk WHERE id = $produk_id")->fetch_assoc();
    if ($stokData && $stokData['stok'] > 0) {
        // Tambah jumlah produk di keranjang
        $koneksi->query("UPDATE keranjang SET jumlah = jumlah + 1 WHERE produk_id = $produk_id");
        // Kurangi stok produk
        $koneksi->query("UPDATE produk SET stok = stok - 1 WHERE id = $produk_id");
    } else {
        // Jika stok habis, beri notifikasi
        $_SESSION['pesan_error'] = "Stok produk habis, tidak dapat menambah lagi.";
    }
}

header("Location: keranjang.php");
exit();
