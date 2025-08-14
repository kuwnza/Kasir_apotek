<?php
include '../koneksi.php';
header('Content-Type: application/json');

if(isset($_POST['member_id']) && isset($_POST['status'])) {
    $member_id = $_POST['member_id']; // Bisa jadi nomor telepon atau ID sesuai penggunaan
    $status = $_POST['status'];

    // Sesuaikan query update berdasarkan kolom yang Anda gunakan, misalnya:
    $stmt = $koneksi->prepare("UPDATE member SET status = ? WHERE id = ?");
    $stmt->bind_param("ss", $status, $member_id);

    if($stmt->execute()){
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $koneksi->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Parameter missing']);
}
?>