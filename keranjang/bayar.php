<?php
include '../koneksi.php';
session_start();


ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

if (!isset($_SESSION['admin'])) {
    header("Location: ../login/login.php");
    exit();
}

// Ambil data dari form
$uang_masuk = isset($_POST['uang']) ? floatval($_POST['uang']) : 0;
$gunakan_poin = isset($_POST['gunakan_poin']) ? intval($_POST['gunakan_poin']) : 0;
$metode_pembayaran = isset($_POST['metode_pembayaran']) ? $_POST['metode_pembayaran'] : 'Cash';

// Ambil data member jika ada
$id_member = null;
$diskon = 0;
if (isset($_GET['no_tlpn']) && $_GET['no_tlpn'] !== '') {
    $telp = $koneksi->real_escape_string($_GET['no_tlpn']);
    $cekMember = $koneksi->query("SELECT * FROM member WHERE no_tlpn LIKE '%$telp%' LIMIT 1");
    if ($cekMember && $cekMember->num_rows > 0) {
        $member = $cekMember->fetch_assoc();
        $id_member = $member['id'];
        // Jika gunakan poin, hitung diskon
        if ($gunakan_poin && $member['point'] > 0) {
            $diskon = $member['point'] * 10; // 1 poin = Rp10
            // Reset poin member setelah digunakan
            $koneksi->query("UPDATE member SET point = 0 WHERE id = $id_member");
        }
    }
}

// Ambil data keranjang
$keranjang = $koneksi->query("
    SELECT k.*, p.nama, p.harga 
    FROM keranjang k 
    JOIN produk p ON k.produk_id = p.id
");

if ($keranjang->num_rows == 0) {
    $_SESSION['pesan_error'] = "Keranjang kosong!";
    header("Location: keranjang.php");
    exit();
}

// Hitung subtotal, pajak, total
$subtotal = 0;
$items = [];
while ($item = $keranjang->fetch_assoc()) {
    $total_item = $item['jumlah'] * $item['harga'];
    $subtotal += $total_item;
    $items[] = [
        'nama_produk' => $item['nama'],
        'harga' => $item['harga'],
        'jumlah' => $item['jumlah'],
        'total' => $total_item
    ];
}
$pajak = $subtotal * 0.11; // Pajak 11%
$total_bayar = $subtotal + $pajak - $diskon;
if ($total_bayar < 0) $total_bayar = 0;

$uang_keluar = $uang_masuk - $total_bayar;
if ($uang_keluar < 0) $uang_keluar = 0;

// Simpan ke tabel transaksi
$id_admin = $_SESSION['admin']['id'];
$modal = ""; // atau "0" jika ingin angka
$stmt = $koneksi->prepare("INSERT INTO transaksi (id_member, id_admin, metode_pembayaran, diskon, modal, uang_masuk, uang_keluar, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param(
    "iisssddd",
    $id_member,
    $id_admin,
    $metode_pembayaran,
    $diskon,
    $modal,
    $uang_masuk,
    $uang_keluar,
    $total_bayar
);
$stmt->execute();
$transaksi_id = $stmt->insert_id;
$stmt->close();

// Simpan detail transaksi
foreach ($items as $item) {
    $stmt = $koneksi->prepare("INSERT INTO detail_transaksi (transaksi_id, nama_produk, harga, jumlah, total) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "isdid",
        $transaksi_id,
        $item['nama_produk'],
        $item['harga'],
        $item['jumlah'],
        $item['total']
    );
    $stmt->execute();
    $stmt->close();
}

// Kosongkan keranjang
$koneksi->query("DELETE FROM keranjang");

// Redirect ke halaman detail transaksi/struk
header("Location: ../transaksi/detail_transaksi.php?id=$transaksi_id");
exit();
