<?php
include "../koneksi.php";
session_start();

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Cek apakah ada session admin
if (!isset($_SESSION['admin'])) {
    echo "<script>alert('Anda harus login sebagai admin!'); location.href='login.php';</script>";
    exit();
}

$adminLoginId = $_SESSION['admin']['id'];

// Cek apakah parameter ID ada
if (!isset($_GET["id"])) {
    echo "<script>alert('ID tidak ditemukan!'); location.href='admin.php';</script>";
    exit();
}

$id = (int)$_GET["id"];

// Cek apakah yang akan dihapus adalah admin yang sedang login
if ($adminLoginId === $id) {
    echo "<script>alert('Anda tidak bisa menghapus akun Anda sendiri saat sedang login!'); location.href='admin.php';</script>";
    exit();
}

// Cek apakah admin dengan ID tersebut ada
$sql_check = "SELECT * FROM admin WHERE id = ?";
$stmt_check = $koneksi->prepare($sql_check);
$stmt_check->bind_param("i", $id);
$stmt_check->execute();
$result = $stmt_check->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Admin tidak ditemukan!'); location.href='admin.php';</script>";
    exit();
}

// Eksekusi penghapusan
$sql_delete = "DELETE FROM admin WHERE id = ?";
$stmt_delete = $koneksi->prepare($sql_delete);
$stmt_delete->bind_param("i", $id);

if ($stmt_delete->execute()) {
    echo "<script>alert('Data admin berhasil dihapus!'); location.href='admin.php';</script>";
} else {
    echo "<script>alert('Gagal menghapus data admin!'); location.href='admin.php';</script>";
}

// Tutup statement & koneksi
$stmt_check->close();
$stmt_delete->close();
$koneksi->close();
?>
