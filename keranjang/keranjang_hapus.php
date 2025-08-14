<?php
include '../koneksi.php';
session_start();

if (isset($_POST['id'])) {
    $produk_id = intval($_POST['id']);
    // Ambil jumlah sebelum dihapus
    $result = $koneksi->query("SELECT jumlah FROM keranjang WHERE produk_id = $produk_id");
    $row = $result->fetch_assoc();
    $jumlah = $row ? $row['jumlah'] : 0;
    // Hapus produk dari keranjang
    $koneksi->query("DELETE FROM keranjang WHERE produk_id = $produk_id");
    // Kembalikan stok produk
    $koneksi->query("UPDATE produk SET stok = stok + $jumlah WHERE id = $produk_id");
}
header("Location: keranjang.php");
exit();