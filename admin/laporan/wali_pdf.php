<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireRole('admin');

$wali_list = query("
    SELECT u.*, COUNT(p.id_peserta) as jumlah_anak
    FROM user u
    LEFT JOIN peserta_didik p ON u.id_user = p.id_wali AND p.status = 'aktif'
    WHERE u.role = 'wali'
    GROUP BY u.id_user
    ORDER BY u.nama
");

$wali_list = $wali_list ?: [];

$total_wali = count($wali_list);
$total_peserta = 0;
$wali_dengan_peserta = 0;

foreach ($wali_list as $wali) {
    $total_peserta += $wali['jumlah_anak'];
    if ($wali['jumlah_anak'] > 0) {
        $wali_dengan_peserta++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Wali & Peserta</title>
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

/* ===== KOP ===== */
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

/* ===== TABLE ===== */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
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
        Total Wali<br><strong><?= $total_wali ?></strong>
    </div>
    <div class="stat-box">
        Wali Aktif<br><strong><?= $wali_dengan_peserta ?></strong>
    </div>
    <div class="stat-box">
        Total Peserta<br><strong><?= $total_peserta ?></strong>
    </div>
</div>

<?php
if (!empty($wali_list)) {

    echo "<table>";
    echo "<thead>";
    echo "<tr>";
    echo "<th>No</th>";
    echo "<th>Nama Wali</th>";
    echo "<th>No. HP</th>";
    echo "<th>Jumlah Peserta</th>";
    echo "<th>Daftar Peserta</th>";
    echo "</tr>";
    echo "</thead>";
    echo "<tbody>";

    $no = 1;

    foreach ($wali_list as $wali) {

        $peserta_wali = query("
            SELECT 
                p.nama_lengkap,
                k.nama_kelas,
                p.skor_kemampuan,
                GROUP_CONCAT(pk.catatan SEPARATOR ' | ') AS catatan
            FROM peserta_didik p
            LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
            LEFT JOIN penilaian_kemampuan pk 
                ON p.id_peserta = pk.id_peserta 
                AND pk.catatan IS NOT NULL 
                AND pk.catatan != ''
            WHERE p.id_wali = ? 
              AND p.status = 'aktif'
            GROUP BY p.id_peserta
            ORDER BY p.nama_lengkap ASC
        ", [$wali['id_user']]) ?: [];

        echo "<tr>";
        echo "<td style='text-align:center;'>" . $no++ . "</td>";
        echo "<td>" . htmlspecialchars($wali['nama']) . "</td>";
        echo "<td>" . htmlspecialchars($wali['no_hp'] ?? '-') . "</td>";
        echo "<td style='text-align:center;'>" . (int)$wali['jumlah_anak'] . "</td>";
        echo "<td>";

        if (!empty($peserta_wali)) {
            foreach ($peserta_wali as $p) {
                echo htmlspecialchars($p['nama_lengkap']);
                echo " (" . htmlspecialchars($p['nama_kelas'] ?: 'Tanpa Kelas') . ")";
                echo " - Skor: " . formatDesimal($p['skor_kemampuan'], 2);

                if (!empty($p['catatan'])) {
                    echo "<br>Catatan: " . htmlspecialchars($p['catatan']);
                }
                echo "<br>";
            }
        } else {
            echo "-";
        }

        echo "</td>";
        echo "</tr>";
    }

    echo "</tbody>";
    echo "</table>";

} else {
    echo "<p>Tidak ada data wali.</p>";
}
?>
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
