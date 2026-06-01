<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('admin');

$id_peserta = $_GET['id'] ?? 0;

// Ambil data peserta lengkap
$peserta = query("
    SELECT p.*, k.nama_kelas, k.kategori, k.rentang_usia,
           u.nama AS nama_wali, u.no_hp AS hp_wali
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    LEFT JOIN user u ON p.id_wali = u.id_user
    WHERE p.id_peserta = ?
", [$id_peserta]);

if (empty($peserta)) {
    redirect('lihat', 'Data peserta tidak ditemukan!', 'danger');
}
$peserta = $peserta[0];

// Ambil riwayat penilaian
$penilaian = query("
    SELECT pn.*, u.nama AS nama_pelatih
    FROM penilaian_kemampuan pn
    LEFT JOIN user u ON pn.id_pelatih = u.id_user
    WHERE pn.id_peserta = ?
    ORDER BY pn.tanggal_penilaian DESC
", [$id_peserta]);

// Helper
function val($v, $suffix = '') {
    return !empty($v) ? htmlspecialchars($v) . $suffix : '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Peserta - <?= sanitize($peserta['nama_lengkap']) ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm 15mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: "Times New Roman", serif;
            font-size: 12px;
            color: #000;
            background: #fff;
        }

        .container {
            width: 210mm;
            margin: auto;
            padding: 15mm 18mm;
        }

        /* ===== KOP SURAT ===== */
        .kop {
            display: flex;
            align-items: center;
            border-bottom: 4px double #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .kop-logo { width: 80px; flex-shrink: 0; }
        .kop-logo img { width: 75px; }

        .kop-text {
            flex: 1;
            text-align: center;
            line-height: 1.25;
        }

        .kop-text h1 {
            font-size: 20px;
            margin: 0;
            letter-spacing: 1px;
        }

        .kop-text p {
            margin: 1px 0;
            font-size: 11px;
        }

        .kop-text .email { color: #0047cc; }

        .kop-spacer { width: 80px; }

        /* ===== JUDUL ===== */
        .judul {
            text-align: center;
            margin: 15px 0;
        }

        .judul h2 {
            font-size: 15px;
            text-decoration: underline;
            margin-bottom: 3px;
            letter-spacing: 1px;
        }

        /* ===== BIODATA TABLE ===== */
        .biodata-section {
            margin-bottom: 12px;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            background: #1e293b;
            color: #fff;
            padding: 5px 10px;
            margin-bottom: 0;
            letter-spacing: 0.5px;
        }

        .biodata {
            width: 100%;
            border-collapse: collapse;
        }

        .biodata td {
            border: 1px solid #000;
            padding: 4px 8px;
            font-size: 12px;
            vertical-align: top;
        }

        .biodata .label {
            width: 180px;
            font-weight: bold;
            background: #f5f5f5;
            white-space: nowrap;
        }

        .biodata .value {
            min-width: 200px;
        }

        .biodata .photo-cell {
            width: 100px;
            text-align: center;
            vertical-align: middle;
            border: 1px solid #000;
            padding: 5px;
        }

        .biodata .photo-cell img {
            width: 90px;
            height: 120px;
            object-fit: cover;
        }

        .photo-placeholder {
            width: 90px;
            height: 120px;
            border: 1px dashed #999;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #999;
            margin: auto;
        }

        /* ===== PENILAIAN TABLE ===== */
        .penilaian-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .penilaian-table th, .penilaian-table td {
            border: 1px solid #000;
            padding: 3px 6px;
            text-align: center;
        }

        .penilaian-table th {
            background: #f5f5f5;
            font-weight: bold;
        }

        /* ===== TANDA TANGAN ===== */
        .ttd {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box {
            text-align: center;
            width: 220px;
        }

        .ttd-box p { margin: 2px 0; font-size: 12px; }
        .ttd-box .nama-ttd {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
        }

        /* ===== PRINT ===== */
        .btn-actions {
            margin-bottom: 15px;
            display: flex;
            gap: 8px;
        }

        .btn-actions a, .btn-actions button {
            padding: 8px 16px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-print { background: #1e293b; color: #fff; }
        .btn-excel { background: #198754; color: #fff; }
        .btn-back { background: #6c757d; color: #fff; }

        @media print {
            .btn-actions { display: none !important; }
            body { margin: 0; }
            .container { padding: 10mm 12mm; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- BUTTONS -->
    <div class="btn-actions">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak PDF</button>
        <a class="btn-excel" href="cetak_peserta_excel?id=<?= $id_peserta ?>">📊 Download Excel</a>
        <a class="btn-back" href="detail/<?= createSlug($peserta['nama_lengkap'] ?: $id_peserta) ?>">← Kembali</a>
    </div>

    <!-- KOP SURAT -->
    <div class="kop">
        <div class="kop-logo">
            <img src="../../assets/gambar/logo_fs-31.png" alt="Logo FS 31">
        </div>
        <div class="kop-text">
            <h1>FS 31 SOCCER SCHOOL</h1>
            <p>Sekretariat : Jl. Teuku Umar XI No. 3A, Kec. Tallo Kota Makassar</p>
            <p>Hp. 081332966841, 081527654553 &nbsp;|&nbsp; Email : <span class="email">fs31soccerschool@gmail.com</span></p>
            <p>Akta Pendirian : No. 19 Tanggal 20 Maret 2019</p>
        </div>
        <div class="kop-spacer"></div>
    </div>

    <!-- JUDUL -->
    <div class="judul">
        <h2>FORMULIR DATA PESERTA DIDIK</h2>
    </div>

    <!-- ===== A. DATA PRIBADI ===== -->
    <div class="biodata-section">
        <div class="section-title">A. DATA PRIBADI</div>
        <table class="biodata">
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="value" colspan="3"><?= val($peserta['nama_lengkap']) ?></td>
                <td class="photo-cell" rowspan="7">
                    <?php if (!empty($peserta['foto_profil']) && file_exists('../../' . $peserta['foto_profil'])): ?>
                        <img src="../../<?= $peserta['foto_profil'] ?>" alt="Foto">
                    <?php else: ?>
                        <div class="photo-placeholder">Pas Foto<br>3x4</div>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">NISN</td>
                <td class="value" colspan="3"><?= val($peserta['nisn']) ?></td>
            </tr>
            <tr>
                <td class="label">NIK</td>
                <td class="value" colspan="3"><?= val($peserta['nik']) ?></td>
            </tr>
            <tr>
                <td class="label">No. Kartu Keluarga</td>
                <td class="value" colspan="3"><?= val($peserta['no_kk']) ?></td>
            </tr>
            <tr>
                <td class="label">Tempat, Tanggal Lahir</td>
                <td class="value" colspan="3">
                    <?= val($peserta['tempat_lahir']) ?>, <?= !empty($peserta['tanggal_lahir']) ? formatTanggalLengkap($peserta['tanggal_lahir']) : '-' ?>
                </td>
            </tr>
            <tr>
                <td class="label">Usia</td>
                <td class="value" colspan="3"><?= val($peserta['usia'], ' Tahun') ?></td>
            </tr>
            <tr>
                <td class="label">Jenis Kelamin</td>
                <td class="value" colspan="3">
                    <?php
                    if ($peserta['jenis_kelamin'] === 'L') echo 'Laki-laki';
                    elseif ($peserta['jenis_kelamin'] === 'P') echo 'Perempuan';
                    else echo '-';
                    ?>
                </td>
            </tr>
            <tr>
                <td class="label">Agama</td>
                <td class="value" colspan="4"><?= val($peserta['agama']) ?></td>
            </tr>
            <tr>
                <td class="label">Alamat</td>
                <td class="value" colspan="4"><?= val($peserta['alamat']) ?></td>
            </tr>
            <tr>
                <td class="label">No. HP / WA</td>
                <td class="value" colspan="4"><?= val($peserta['no_hp']) ?></td>
            </tr>
        </table>
    </div>

    <!-- ===== B. DATA ORANG TUA / WALI ===== -->
    <div class="biodata-section">
        <div class="section-title">B. DATA ORANG TUA / WALI</div>
        <table class="biodata">
            <tr>
                <td class="label">Nama Ayah</td>
                <td class="value"><?= val($peserta['nama_ayah']) ?></td>
            </tr>
            <tr>
                <td class="label">Nama Ibu</td>
                <td class="value"><?= val($peserta['nama_ibu']) ?></td>
            </tr>
            <?php if (!empty($peserta['nama_wali'])): ?>
            <tr>
                <td class="label">Wali Terdaftar</td>
                <td class="value"><?= sanitize($peserta['nama_wali']) ?><?= !empty($peserta['hp_wali']) ? ' (HP: ' . sanitize($peserta['hp_wali']) . ')' : '' ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <!-- ===== C. RIWAYAT PENDIDIKAN ===== -->
    <div class="biodata-section">
        <div class="section-title">C. RIWAYAT PENDIDIKAN</div>
        <table class="biodata">
            <tr>
                <td class="label">Asal SD / MI</td>
                <td class="value"><?= val($peserta['asal_sd']) ?></td>
            </tr>
            <tr>
                <td class="label">Asal SMP / MTs</td>
                <td class="value"><?= val($peserta['asal_smp']) ?></td>
            </tr>
            <tr>
                <td class="label">Asal SMA / MA</td>
                <td class="value"><?= val($peserta['asal_sma']) ?></td>
            </tr>
            <tr>
                <td class="label">Perguruan Tinggi</td>
                <td class="value"><?= val($peserta['perguruan_tinggi']) ?></td>
            </tr>
        </table>
    </div>

    <!-- ===== D. DATA SEPAK BOLA ===== -->
    <div class="biodata-section">
        <div class="section-title">D. DATA SEPAK BOLA</div>
        <table class="biodata">
            <tr>
                <td class="label">Kelas</td>
                <td class="value"><?= val($peserta['nama_kelas']) ?><?= !empty($peserta['rentang_usia']) ? ' (' . sanitize($peserta['rentang_usia']) . ')' : '' ?></td>
            </tr>
            <tr>
                <td class="label">No. Punggung</td>
                <td class="value"><?= val($peserta['no_punggung']) ?></td>
            </tr>
            <tr>
                <td class="label">Posisi</td>
                <td class="value"><?= val($peserta['posisi']) ?></td>
            </tr>
            <tr>
                <td class="label">Tinggi Badan</td>
                <td class="value"><?= $peserta['tinggi_badan'] ? $peserta['tinggi_badan'] . ' cm' : '-' ?></td>
            </tr>
            <tr>
                <td class="label">Berat Badan</td>
                <td class="value"><?= $peserta['berat_badan'] ? $peserta['berat_badan'] . ' kg' : '-' ?></td>
            </tr>
            <tr>
                <td class="label">Skor Kemampuan</td>
                <td class="value"><?= $peserta['skor_kemampuan'] ? formatDesimal($peserta['skor_kemampuan']) : '-' ?></td>
            </tr>
            <tr>
                <td class="label">Status</td>
                <td class="value"><?= ucfirst($peserta['status'] ?? '-') ?></td>
            </tr>
            <tr>
                <td class="label">Pengalaman Kompetisi</td>
                <td class="value"><?= !empty($peserta['pengalaman_kompetisi']) ? nl2br(sanitize($peserta['pengalaman_kompetisi'])) : '-' ?></td>
            </tr>
        </table>
    </div>

    <!-- ===== E. RIWAYAT PENILAIAN ===== -->
    <?php if (!empty($penilaian)): ?>
    <div class="biodata-section">
        <div class="section-title">E. RIWAYAT PENILAIAN KEMAMPUAN</div>
        <table class="penilaian-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Pelatih</th>
                    <th>Skor Teknik</th>
                    <th>Skor Fisik</th>
                    <th>Skor Total</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($penilaian as $n): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= formatTanggal($n['tanggal_penilaian']) ?></td>
                    <td style="text-align:left;"><?= sanitize($n['nama_pelatih']) ?></td>
                    <td><?= formatDesimal($n['skor_teknik']) ?></td>
                    <td><?= formatDesimal($n['skor_fisik']) ?></td>
                    <td><strong><?= formatDesimal($n['skor_total']) ?></strong></td>
                    <td style="text-align:left;"><?= $n['catatan'] ?: '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- TANDA TANGAN -->
    <div class="ttd">
        <div class="ttd-box">
            <p>Makassar, <?= formatTanggalLengkap(date('Y-m-d')) ?></p>
            <p>Pelatih Kepala</p>
            <p class="nama-ttd">FADLY SANUSI</p>
            <p style="font-size:10px;">(Eks Pemain Sepakbola Profesional)</p>
        </div>
    </div>

</div>

</body>
</html>
