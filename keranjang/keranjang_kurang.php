<?php
include '../koneksi.php';
session_start();

if (isset($_POST['id'])) {
    $produk_id = intval($_POST['id']);
    // Ambil jumlah sekarang
    $result = $koneksi->query("SELECT jumlah FROM keranjang WHERE produk_id = $produk_id");
    $row = $result->fetch_assoc();
    if ($row && $row['jumlah'] > 1) {
        // Kurangi jumlah produk di keranjang
        $koneksi->query("UPDATE keranjang SET jumlah = jumlah - 1 WHERE produk_id = $produk_id");
        // Tambah stok produk
        $koneksi->query("UPDATE produk SET stok = stok + 1 WHERE id = $produk_id");
    } else {
        // Jika jumlah tinggal 1, hapus dari keranjang
        $koneksi->query("DELETE FROM keranjang WHERE produk_id = $produk_id");
        // Tambah stok produk
        $koneksi->query("UPDATE produk SET stok = stok + 1 WHERE id = $produk_id");
    }
}
header("Location: keranjang.php");
exit();