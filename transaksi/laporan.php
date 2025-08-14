<?php
require '../vendor/dompdf/autoload.inc.php';
include "../koneksi.php";

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

// Ambil filter
$bulan_dari = isset($_GET['bulan_dari']) ? (int)$_GET['bulan_dari'] : null;
$bulan_sampai = isset($_GET['bulan_sampai']) ? (int)$_GET['bulan_sampai'] : null;
$tahun = isset($_GET['tahun']) && $_GET['tahun'] != '' ? (int)$_GET['tahun'] : null;

// Filter WHERE
$where = [];
if ($tahun) {
    $where[] = "YEAR(tanggal_transaksi) = $tahun";
}
if ($bulan_dari && $bulan_sampai) {
    $where[] = "MONTH(tanggal_transaksi) BETWEEN $bulan_dari AND $bulan_sampai";
}

// Query transaksi untuk ringkasan laporan
$sql = "
SELECT 
    MONTH(t.tanggal_transaksi) AS bulan,
    YEAR(t.tanggal_transaksi) AS tahun,
    SUM(dt.total) AS total_penjualan,
    COUNT(DISTINCT t.id) AS total_transaksi,
    SUM(dt.total - (p.modal * dt.jumlah)) AS laba_bersih
FROM transaksi t
JOIN detail_transaksi dt ON t.id = dt.transaksi_id
JOIN produk p ON dt.nama_produk = p.nama
" . (!empty($where) ? " WHERE " . implode(" AND ", $where) : "") . "
GROUP BY MONTH(t.tanggal_transaksi), YEAR(t.tanggal_transaksi)
ORDER BY tahun ASC, bulan ASC
";


$result = $koneksi->query($sql);

// Data untuk tabel
$total_semua_penjualan = 0;
$total_semua_transaksi = 0;
$total_semua_laba = 0;
$rows = [];

$labels = [];
$salesValues = [];
$profitValues = [];

while ($row = $result->fetch_assoc()) {
    $bulanNama = date('F', mktime(0, 0, 0, $row['bulan'], 1));
    $tahunRow = $row['tahun'];

    $total_penjualan = (float) $row['total_penjualan'];
    $total_transaksi = (int) $row['total_transaksi'];
    $laba_bersih = (float) $row['laba_bersih'];

    $total_semua_penjualan += $total_penjualan;
    $total_semua_transaksi += $total_transaksi;
    $total_semua_laba += $laba_bersih;

    $rows[] = [
        'bulan' => $bulanNama,
        'tahun' => $tahunRow,
        'penjualan' => $total_penjualan,
        'transaksi' => $total_transaksi,
        'laba' => $laba_bersih
    ];

    $labels[] = $bulanNama;
    $salesValues[] = $total_penjualan;
    $profitValues[] = $laba_bersih;
}

// Buat grafik dari quickchart.io
$chartConfig = [
    'type' => 'bar',
    'data' => [
        'labels' => $labels,
        'datasets' => [
            [
                'label' => 'Keuntungan',
                'data' => $profitValues,
                'backgroundColor' => 'rgba(75, 192, 192, 0.6)'
            ],
            [
                'label' => 'Total Penjualan',
                'data' => $salesValues,
                'backgroundColor' => 'rgba(153, 102, 255, 0.6)'
            ]
        ]
    ]
];

$chartUrl = 'https://quickchart.io/chart?c=' . urlencode(json_encode($chartConfig));
$chartImage = base64_encode(file_get_contents($chartUrl));

// Periode teks
$periode_bulan = ($bulan_dari && $bulan_sampai) 
    ? date('F', mktime(0, 0, 0, $bulan_dari, 1)) . " - " . date('F', mktime(0, 0, 0, $bulan_sampai, 1))
    : "Semua";

$periode_tahun = $tahun ? $tahun : "Semua";

// Bangun HTML
$html = '<h2 style="text-align:center;">Laporan Ringkasan Transaksi</h2>';
$html .= '<p><strong>Bulan:</strong> ' . $periode_bulan . '</p>';
$html .= '<p><strong>Tahun:</strong> ' . $periode_tahun . '</p>';

$html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">
<thead>
    <tr style="background-color:#f2f2f2;">
        <th>Bulan</th>
        <th>Tahun</th>
        <th>Total Penjualan</th>
        <th>Total Transaksi</th>
        <th>Laba Bersih</th>
    </tr>
</thead><tbody>';

foreach ($rows as $r) {
    $html .= '<tr>
        <td>' . $r['bulan'] . '</td>
        <td>' . $r['tahun'] . '</td>
        <td>Rp. ' . number_format($r['penjualan'], 0, ',', '.') . '</td>
        <td>' . $r['transaksi'] . '</td>
        <td>Rp. ' . number_format($r['laba'], 0, ',', '.') . '</td>
    </tr>';
}

$html .= '<tr style="font-weight:bold; background:#e0e0e0;">
    <td colspan="2" style="text-align:right;">Total</td>
    <td>Rp. ' . number_format($total_semua_penjualan, 0, ',', '.') . '</td>
    <td>' . $total_semua_transaksi . '</td>
    <td>Rp. ' . number_format($total_semua_laba, 0, ',', '.') . '</td>
</tr>';

$html .= '</tbody></table>';

// Tambahkan Diagram
$html .= '<h3 style="margin-top:30px;">Diagram Penjualan & Keuntungan per Bulan</h3>';
$html .= '<div style="text-align:center;"><img src="data:image/png;base64,' . $chartImage . '" style="width:90%; max-height:400px;"></div>';

// Buat PDF
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('laporan-ringkasan.pdf', ['Attachment' => true]);
exit;
?>
