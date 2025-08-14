<?php
include "../koneksi.php"; // Pastikan file koneksi dimasukkan

if (isset($_GET["id"])) {
    $id = $_GET["id"];

    // Cek apakah kategori masih digunakan oleh produk
    $cek = $koneksi->prepare("SELECT COUNT(*) AS total FROM produk WHERE kategori_id = ?");
    $cek->bind_param("i", $id);
    $cek->execute();
    $result = $cek->get_result()->fetch_assoc();

    if ($result['total'] > 0) {
        echo "<script>alert('Gagal menghapus! Kategori masih digunakan oleh produk.'); location.href='kategori.php';</script>";
        exit();
    }

    // Jika tidak digunakan, lanjutkan penghapusan
    $sql = "DELETE FROM kategori WHERE id = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo "<script>alert('Data berhasil dihapus!'); location.href='kategori.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus data!'); location.href='kategori.php';</script>";
    }

    $stmt->close();
    $koneksi->close();
} else {
    echo "<script>alert('ID tidak ditemukan!'); location.href='kategori.php';</script>";
}
?>
