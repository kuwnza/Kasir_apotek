<?php
include '../koneksi.php';

session_start();
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['admin'])) {
    header("Location: ../login/login.php");
    exit();
}

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Ambil data keranjang
$query = "SELECT keranjang.*, keranjang.produk_id, produk.nama, produk.harga, produk.gambar 
          FROM keranjang 
          JOIN produk ON keranjang.produk_id = produk.id";
$result = $koneksi->query($query);

$total = 0;
$items = [];
while ($row = $result->fetch_assoc()) {
    $total += $row['harga'] * $row['jumlah'];
    $items[] = $row;
}

// Jika keranjang kosong, redirect ke halaman produk
if (empty($items)) {
    echo "<script>alert('Keranjang kosong! Silakan tambahkan produk.'); window.location.href='list-produk.php';</script>";
    exit();
}

$total_setelah_potongan = $total - (isset($potongan_poin) ? $potongan_poin : 0);
$pajak = $total_setelah_potongan * 0.02;
$total_final = $total_setelah_potongan + $pajak;

// Proses simpan transaksi jika form dikirim
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $member_id = !empty($_POST['member_id']) ? $_POST['member_id'] : null;
    $admin_id = $_SESSION['admin']['id']; // ganti dengan session admin jika ada
    $tanggal = date('Y-m-d');
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $uang_masuk = $_POST['uang'];
    $uang_keluar = $uang_masuk - $total;

    if ($member_id) {
        // $poin = $member['poin'] + $total * 0.1; // 10% dari total belanja
        // tiap belanja 10.000 maka akan bertambah 1 poin
        $poin = $total / 1000; // 10 poin untuk setiap 10.000
        $koneksi->query("UPDATE member SET point = point + $poin WHERE id = $member_id");
    }

    $gunakan_poin = isset($_POST['gunakan_poin']) && $_POST['gunakan_poin'] == 1;

    $potongan_poin = 0;
    if ($member_id && $gunakan_poin) {
        $ambil_poin = $koneksi->query("SELECT point FROM member WHERE id = $member_id")->fetch_assoc();
        $poin = (int) $ambil_poin['point'];
        $potongan_poin = $poin * 10;

        // Kurangi poin setelah digunakan
        $koneksi->query("UPDATE member SET point = 0 WHERE id = $member_id");
    }


    $uang_keluar = $uang_masuk - $total_final + $potongan_poin;


    // Simpan data transaksi    
    $member_id_sql = ($member_id !== null && $member_id !== '') ? "'$member_id'" : "NULL";
    $insert_transaksi = "INSERT INTO transaksi (id_member, id_admin, metode_pembayaran, uang_masuk, uang_keluar, total, tanggal_transaksi, diskon)
                    VALUES ($member_id_sql, $admin_id, '$metode_pembayaran', $uang_masuk, $uang_keluar, $total_final, NOW(), $potongan_poin)";
    $koneksi->query($insert_transaksi);

    // Ambil ID transaksi yang baru dibuat
    $transaksi_id = $koneksi->insert_id;

    if (isset($member_id_sql)) {
        $nowPlus30 = date('Y-m-d H:i:s', strtotime('+30 seconds'));
        // $updateStatusMember = "UPDATE member SET status = 'aktif' WHERE id = $member_id_sql";
        $updateStatusMember = "UPDATE member SET expart = '$nowPlus30' WHERE id = $member_id_sql";
        $koneksi->query($updateStatusMember);
    }

    // Simpan detail transaksi
    foreach ($items as $item) {
        $produk_id = $item['produk_id'];
        $jumlah = $item['jumlah'];
        $harga = $item['harga'];
        $total_harga = $harga * $jumlah;

        $insert_detail = "INSERT INTO detail_transaksi (transaksi_id, nama_produk, harga, jumlah, total)
                          VALUES ($transaksi_id, '{$item['nama']}', $harga, $jumlah, $total_harga)";
        $koneksi->query($insert_detail);
    }

    // Kosongkan keranjang
    $koneksi->query("DELETE FROM keranjang");

    //ambil id transaksi terakhir
    

    echo "<script>alert('Transaksi berhasil!'); window.location.href='../transaksi/struk.php?id=$transaksi_id';</script>";
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Halaman Transaksi</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            display: flex;
            height: 100vh;
            background-color: #f4f4f4;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background: #4CAF50;
            padding: 20px;
            color: white;
            min-height: 100vh;
        }

        .profile-picture {
            font-size: 80px;
            background: #eee;
            width: 65px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 10px;
        }

        .sidebar h2 {
            margin-bottom: 20px;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            padding: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            border-radius: 50px;
            transition: background 0.3s;
        }

        .sidebar li:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .sidebar .active {
            background: white;
            color: #4CAF50;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 20px;
        }

        .main-content h1 {
            margin-bottom: 20px;
        }

        .content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px;
        }

        .cart-container {
            display: flex;
            gap: 20px;
        }

        .cart-items {
            flex: 2;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .item {
            background-color: #e0e0e0;
            padding: 20px;
            border-radius: 10px;
        }

        .summary {
            flex: 1;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
        }

        .summary h3 {
            margin-bottom: 10px;
        }

        .summary input[type="text"] {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
        }

        .summary .info {
            margin: 10px 0;
        }

        .summary .pay-section {
            margin-top: 20px;
        }

        .summary button {
            width: 100%;
            padding: 10px;
            background-color: #2eb95c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .summary .payment-method {
            margin-bottom: 10px;
        }

        .summary select {
            width: 100%;
            padding: 8px;
        }

        #member-section {
            display: block;
        }

        #member-section label {
            display: block;
            margin-bottom: 10px;
        }

        #member-section input[type="text"] {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
        }

        #member-section input[type="checkbox"] {
            margin-right: 5px;
        }

        .info p {
            margin: 5px 0;
        }

        .info span {
            font-weight: bold;
        }
    </style>
</head>

<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <a href="../profil.php" style="text-decoration: none; color: inherit;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <img class="profile-picture" src="../uploads/<?= htmlspecialchars($_SESSION['admin']['gambar']); ?>" alt="Profile Image">
                <h2><?= htmlspecialchars($_SESSION['admin']['nama']); ?></h2>
            </div>
        </a>
        <ul>
            <?php if ($_SESSION['admin']['role'] === 'super_admin' || $_SESSION['admin']['role'] === 'admin') : ?>
            <li onclick="window.location.href='../dashbord.php'">🏠 Dashboard</li>
            <li onclick="window.location.href='../kategori/kategori.php'">📂 Kategori</li>                <li onclick="window.location.href='../member/member.php'">👥 Member</li>
            <li onclick="window.location.href='../admin/admin.php'">👥 Admin</li>
            <li onclick="window.location.href='../produk/produk.php'">📦 Produk</li>
            <li onclick="window.location.href='../transaksi/transaksi.php'">💰 Transaksi</li>
            <?php endif; ?>
            <li class="active">🛒Keranjang</li>
            <li onclick="window.location.href='../login/logout.php'">🚪 Quit</li>
        </ul>
    </div>

    <div class="content">
        <h2>Keranjang</h2>
        <div class="cart-container">
            <div class="cart-items">
                <?php foreach ($items as $item): ?>
                    <div class="item">
                        <img src="../uploads/<?= htmlspecialchars($item['gambar']); ?>" alt="<?= htmlspecialchars($item['nama']); ?>" style="width: 100%; height: 150px; object-fit: cover; border-radius: 10px; margin-bottom: 10px;">
                        <strong><?= htmlspecialchars($item['nama']); ?></strong>
                        <p>Rp. <?= number_format($item['harga'], 0, ',', '.'); ?></p>
                        <p>Jumlah: <?= $item['jumlah']; ?></p>
                        <form method="POST" action="hapus_keranjang.php" style="margin-top: 10px;">
                            <input type="hidden" name="produk_id" value="<?= $item['produk_id']; ?>">
                            <button type="submit" style="background: #e74c3c; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer;">Hapus</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="summary">
                <form method="POST">
                    <input type="hidden" name="gunakan_poin" id="gunakan_poin_input" value="0">
                    <h3>Pembayaran</h3>
                    <label>
                        <input type="radio" name="pakai_member" value="ya"> Gunakan Member
                    </label>
                    <label style="margin-left: 10px;">
                        <input type="radio" name="pakai_member" value="tidak" checked> Tanpa Member
                    </label>
                    <br><br>

                    <div id="member-section">
                        <label for="searchMember">No Telepon Member:</label>
                        <input type="hidden" id="member_id" name="member_id" />
                        <input type="text" id="searchMember" placeholder="Masukkan No Telepon" />
                        <button type="button" id="searchMemberBtn" onclick="cariMember()" style="margin-top: 10px;">Cari</button>
                        <script>

                        </script>

                        <label style="margin-top: 10px;">
                            <input type="checkbox" id="gunakan_poin" disabled> Gunakan Poin Member
                        </label>
                        <p>Poin: <span id="poin_member">0</span></p>
                        <p>Potongan Harga: Rp. <span id="potongan_poin">0</span></p>
                    </div>

                    <div class="info">
                        <p>Subtotal: Rp. <?php echo number_format($total, 0, ',', '.'); ?></p>
                        <p>Pajak (2%): Rp. <span id="pajak"></span></p>

                        <label for="uang">Uang Dibayar:</label>
                        <input type="text" id="uang" name="uang" placeholder="Masukkan Nominal Uang" style="margin-top: 10px;" required />

                        <p>Total: Rp. <?php echo number_format($total_final, 0, ',', '.'); ?></p>
                        <p>Kembalian: Rp. <span id="kembalian">0</span></p>
                    </div>

                    <div class="pay-section">
                        <label for="payment">Metode Pembayaran</label>
                        <select id="payment" name="metode_pembayaran" style="margin-top: 10px; margin-bottom: 10px;">
                            <option value="Cash">Cash</option>
                        </select>
                        <!-- Tombol Bayar Sekarang -->
                        <button type="submit" <?= empty($items) ? 'disabled' : ''; ?>>Bayar Sekarang</button>
                    </div>
                </form>
                <a href="list-produk.php"><button style="margin-top: 5px;">Tambah Produk</button></a>
            </div>
        </div>
    </div>
    <script>
        const total = <?php echo $total; ?>;
        const potonganPoin = <?php echo isset($potongan_poin) ? $potongan_poin : 0; ?>;
        const totalSetelahPotongan = total - potonganPoin;
        const pajak = totalSetelahPotongan * 0.02; //pajak 2%
        const totalBayar = totalSetelahPotongan + pajak;
        let member = false;

        document.getElementById('pajak').innerText = pajak.toLocaleString('id-ID');

        document.getElementById('uang').addEventListener('input', function() {
            const uangDibayar = parseFloat(this.value.replace(/[^0-9]/g, '')) || 0; // Handle non-numeric input
            const kembalian = uangDibayar - totalBayar;
            document.getElementById('kembalian').innerText = kembalian > 0 ? kembalian.toLocaleString('id-ID') : 0;
        });

        document.getElementById('gunakan_poin').addEventListener('change', function() {
            updateKembalianDanPotongan();
        });

        document.getElementById('uang').addEventListener('input', updateKembalianDanPotongan);

        function updateKembalianDanPotongan() {
            const pajak = total * 0.02;
            let totalSetelahPajak = total + pajak;
            let potongan = 0;

            if (document.getElementById('gunakan_poin').checked) {
                const poin = parseInt(document.getElementById('gunakan_poin').dataset.poin || '0');
                potongan = poin * 10; // 1 poin = Rp. 10
            }

            totalSetelahPajak -= potongan;

            document.getElementById('potongan_poin').innerText = potongan.toLocaleString('id-ID');

            const uangDibayar = parseFloat(document.getElementById('uang').value.replace(/[^0-9]/g, '')) || 0;
            const kembalian = uangDibayar - totalSetelahPajak;
            document.getElementById('kembalian').innerText = kembalian > 0 ? kembalian.toLocaleString('id-ID') : 0;
        }

        document.getElementById('gunakan_poin').addEventListener('change', function() {
            document.getElementById('gunakan_poin_input').value = this.checked ? 1 : 0;
        });



        function cariMember() {
            const searchValue = document.getElementById('searchMember').value.trim();

            if (!searchValue) {
                alert('Masukkan nomor telepon untuk mencari.');
                return;
            }

            const formData = new FormData();
            formData.append('phone', searchValue);

            fetch('../member/searchMember.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.id) {
                        document.getElementById('member_id').value = data.id;
                        document.getElementById('searchMember').setAttribute('readonly', true);
                        alert('Member ditemukan: ' + data.nama);
                        let member = true;

                        document.getElementById('poin_member').innerText = data.point || 0;
                        document.getElementById('gunakan_poin').disabled = false;
                        document.getElementById('gunakan_poin').dataset.poin = data.point || 0;
                    } else {
                        alert('Member tidak ditemukan.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat mencari member.');
                });
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('searchMember').addEventListener('keypress', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    cariMember();
                }
            });
        });

        let keranjangTimeout;

        function startKeranjangTimer() {
            clearTimeout(keranjangTimeout);
            keranjangTimeout = setTimeout(function() {
                // Hapus keranjang via AJAX
                fetch('hapus_keranjang_otomatis.php', {
                        method: 'POST'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Keranjang otomatis dihapus karena tidak ada pembayaran selama 30 detik.');
                            window.location.reload();
                        }
                    });
            }, 30000); // 30 detik
        }

        // Cek apakah keranjang ada isinya dari PHP
        const keranjangAdaProduk = <?= !empty($items) ? 'true' : 'false' ?>;

        // Mulai timer hanya jika keranjang tidak kosong
        if (keranjangAdaProduk) {
            startKeranjangTimer();

            // Reset timer jika ada interaksi pada form pembayaran
            document.querySelectorAll('input, select, button').forEach(function(el) {
                el.addEventListener('input', startKeranjangTimer);
                el.addEventListener('click', startKeranjangTimer);
            });
        }

        // Fungsi untuk mengatur input member
        function toggleMemberInput() {
            const pakaiMember = document.querySelector('input[name="pakai_member"]:checked').value;
            const searchMember = document.getElementById('searchMember');
            const memberId = document.getElementById('member_id');
            if (pakaiMember === 'ya') {
                searchMember.disabled = false;
            } else {
                searchMember.disabled = true;
                searchMember.value = '';
                memberId.value = '';
                searchMember.removeAttribute('readonly');
                // add atribute required
                searchMember.setAttribute('required', 'required');
            }
        }

        //  // Fungsi untuk meng-update status member melalui AJAX
        // function updateMemberStatus(status) {
        //     // Gunakan nilai no telepon dari input hidden member_id
        //     var member = document.getElementById('member_id').value;
        //     if(member) {
        //         fetch('http://localhost/kasir/member/update_member_status.php', {
        //             method: 'POST',
        //             headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        //             body: 'member_id=' + encodeURIComponent(member) + '&status=' + encodeURIComponent(status)
        //         })
        //         .then(response => response.json())
        //         .then(data => {
        //             if(data.success) {
        //                 console.log('Member status updated to ' + status);
        //             } else {
        //                 console.error('Failed to update status');
        //             }
        //         })
        //         .catch(error => console.error('Error:', error));
        //     }
        // }

        // // Timer untuk ubah status member menjadi tidak aktif jika tidak ada transaksi selama 30 detik
        // let transaksiTimer = setTimeout(function() {
        //     updateMemberStatus('tidak_aktif');
        //     alert('Status member berubah menjadi tidak aktif karena tidak melakukan transaksi selama 30 detik.');
        // }, 8000); // 30 detik

        // // Reset timer dan update status menjadi aktif ketika form disubmit (transaksi dilakukan)
        // const formPembayaran = document.querySelector('.summary form');
        // formPembayaran.addEventListener('submit', function(event) {
        //     clearTimeout(transaksiTimer);
        //     updateMemberStatus('aktif');
        // });

        // Event listener untuk radio button
        document.querySelectorAll('input[name="pakai_member"]').forEach(function(el) {
            el.addEventListener('change', toggleMemberInput);
        });

        // Inisialisasi saat halaman dimuat
        toggleMemberInput();

        function toggleMemberInput() {
            const pakaiMember = document.querySelector('input[name="pakai_member"]:checked').value;
            const memberSection = document.getElementById('member-section');
            const searchMember = document.getElementById('searchMember');
            const memberId = document.getElementById('member_id');

            if (pakaiMember === 'ya') {
                memberSection.style.display = 'block';
                searchMember.disabled = false;
            } else {
                memberSection.style.display = 'none';
                searchMember.disabled = true;
                searchMember.value = '';
                memberId.value = '';
                searchMember.removeAttribute('readonly');
                document.getElementById('poin_member').innerText = '0';
                document.getElementById('potongan_poin').innerText = '0';
                document.getElementById('gunakan_poin').checked = false;
                document.getElementById('gunakan_poin').disabled = true;
            }
        }
    </script>

</body>

</html>