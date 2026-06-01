<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireRole('admin');

$metrik = query("SELECT * FROM metrik_evaluasi ORDER BY id_metrik DESC LIMIT 1");
$metrik_data = !empty($metrik) ? $metrik[0] : null;

$validasi_stats = query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN validasi IN ('tepat', 'tidak_tepat') THEN 1 ELSE 0 END) as sudah_validasi,
    SUM(CASE WHEN validasi = 'belum' THEN 1 ELSE 0 END) as belum_validasi
    FROM hasil_klasifikasi");

$stats = ($validasi_stats && count($validasi_stats) > 0) ? $validasi_stats[0] : ['total' => 0, 'sudah_validasi' => 0, 'belum_validasi' => 0];
$persen_validasi = $stats['total'] > 0 ? round(($stats['sudah_validasi'] / $stats['total']) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Akurasi & Validasi</title>
    <style>
* {
    box-sizing: border-box;
}

body {
    font-family: "Times New Roman", serif;
    font-size: 12px;
    background: #fff;
}

.container {
    width: 210mm;
    margin: auto;
    padding: 20mm;
}

/* ===== KOP SURAT ===== */
.kop {
    display: grid;
    grid-template-columns: 90px 1fr 90px;
    align-items: center;
    border-bottom: 3px solid #000;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.kop-logo img {
    width: 120px;
}

.kop-text {
    text-align: center;
    line-height: 1.2;
}

.kop-text h1 {
    font-size: 23px;
    margin: 0;
    font-weight: bold;
}

.kop-text p {
    margin: 2px 0;
    font-size: 13px;
}

/* ===== STATS ===== */
.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin: 20px 0;
}

.stat-box {
    border: 1px solid #000;
    text-align: center;
    padding: 10px;
}

/* ===== SECTION ===== */
.section {
    margin-top: 25px;
}

.section h3 {
    font-size: 14px;
    border-bottom: 2px solid #000;
    padding-bottom: 5px;
    margin-bottom: 10px;
}

/* ===== TABLE ===== */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th, td {
    border: 1px solid #000;
    padding: 6px;
    font-size: 11px;
}

th {
    background: #f2f2f2;
    text-align: center;
}

/* ===== TTD ===== */
.ttd {
    width: 100%;
    margin-top: 40px;
}

.ttd .kanan {
    width: 40%;
    float: right;
    text-align: center;
}

.nama-ttd {
    margin-top: 60px;
    font-weight: bold;
    text-decoration: underline;
}

/* ===== PRINT ===== */
@media print {
    .btn-print {
        display: none;
    }
}

    </style>
</head>
<body>
    <div class="container">
<div class="kop">
    <div class="kop-logo">
        <img src="../../assets/gambar/logo_fs-31.png" alt="Logo FS 31">
    </div>

    <div class="kop-text">
        <h1>FS 31 SOCCER SCHOOL</h1>
        <p>Sekretariat : Jl. Teuku Umar XI No. 3A, Kec. Tallo Kota Makassar</p>
        <p>Hp. 081332966841, 081527654553 | Email : fs31soccerschool@gmail.com</p>
        <p>Akta Pendirian : No. 19 Tanggal 20 Maret 2019</p>
    </div>

    <div></div>
</div>


        <button class="btn-print" onclick="window.print();">🖨️ Cetak / Simpan PDF</button>

<div class="stats">
    <div class="stat-box">
        Total Peserta<br><strong><?= $stats['total'] ?></strong>
    </div>
    <div class="stat-box">
        Sudah Validasi<br><strong><?= $stats['sudah_validasi'] ?></strong>
    </div>
    <div class="stat-box">
        Belum Validasi<br><strong><?= $stats['belum_validasi'] ?></strong>
    </div>
</div>


<p><strong>Persentase Validasi:</strong> <?= $persen_validasi ?>%</p>


<div class="section">
    <h3>Metrik Evaluasi K-Means</h3>
    <table>
        <tr>
            <th>Metrik</th>
            <th>Nilai</th>
        </tr>
        <tr>
            <td>Silhouette Score</td>
            <td><?= formatDesimal($metrik_data['silhouette_score'],4) ?></td>
        </tr>
        <tr>
            <td>Davies-Bouldin Index</td>
            <td><?= formatDesimal($metrik_data['davies_bouldin_index'],4) ?></td>
        </tr>
        <tr>
            <td>Jumlah Iterasi</td>
            <td><?= $metrik_data['jumlah_iterasi'] ?></td>
        </tr>
        <tr>
            <td>Tanggal Evaluasi</td>
            <td><?= formatTanggalLengkap($metrik_data['tanggal_evaluasi']) ?></td>
        </tr>
        <tr>
            <td>Keterangan</td>
            <td><?= htmlspecialchars($metrik_data['keterangan'] ?? '-') ?></td>
        </tr>
    </table>
</div>


<div class="section">
    <h3>Interpretasi Hasil</h3>
    <p>Silhouette tinggi (lebih dari 0,5) menunjukkan kualitas klasifikasi yang baik.</p>
    <p>Nilai Davies-Bouldin yang rendah menunjukkan pemisahan cluster yang semakin jelas.</p>
    <p>Jumlah iterasi yang kecil menandakan algoritma K-Means cepat mencapai kondisi konvergen.</p>
    <p>Seluruh peserta perlu divalidasi oleh admin untuk memastikan hasil klasifikasi akurat.</p>
</div>

        <div class="ttd">
    <div class="kanan">
        <p>Makassar, <?= formatTanggalLengkap(date('Y-m-d')) ?></p>
        <p>Pelatih Kepala</p>
        <p class="nama-ttd">FADLY SANUSI</p>
        <p>(Eks Pemain Sepakbola Profesional)</p>
    </div>
    <div style="clear: both;"></div>
</div>

    </div>
</body>
</html>
