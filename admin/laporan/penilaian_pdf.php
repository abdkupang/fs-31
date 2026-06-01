<?php
session_start();

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireRole('admin');

/* =======================
   FILTER INPUT
======================= */
$filter_peserta = $_GET['peserta'] ?? 'all';
$filter_pelatih = $_GET['pelatih'] ?? 'all';
$filter_bulan   = $_GET['bulan'] ?? '';
$filter_tahun   = $_GET['tahun'] ?? '';
$filter_start   = $_GET['start'] ?? '';
$filter_end     = $_GET['end'] ?? '';

/* =======================
   QUERY DATA
======================= */
$sql = "
    SELECT 
        pk.*,
        p.nama_lengkap,
        u.nama AS nama_pelatih,
        DATE_FORMAT(pk.tanggal_penilaian, '%d-%m-%Y') AS tgl_format
    FROM penilaian_kemampuan pk
    JOIN peserta_didik p ON pk.id_peserta = p.id_peserta
    JOIN user u ON pk.id_pelatih = u.id_user
    WHERE 1=1
";

$params = [];

if ($filter_peserta !== 'all') {
    $sql .= " AND pk.id_peserta = ?";
    $params[] = $filter_peserta;
}

if ($filter_pelatih !== 'all') {
    $sql .= " AND pk.id_pelatih = ?";
    $params[] = $filter_pelatih;
}

if (!empty($filter_start) && !empty($filter_end)) {
    $sql .= " AND DATE(pk.tanggal_penilaian) BETWEEN ? AND ?";
    $params[] = $filter_start;
    $params[] = $filter_end;
} else {
    if (!empty($filter_bulan)) {
        $sql .= " AND MONTH(pk.tanggal_penilaian) = ?";
        $params[] = $filter_bulan;
    }
    if (!empty($filter_tahun)) {
        $sql .= " AND YEAR(pk.tanggal_penilaian) = ?";
        $params[] = $filter_tahun;
    }
}

$sql .= " ORDER BY pk.tanggal_penilaian DESC";

$penilaian_list = query($sql, $params);

/* =======================
   DATA STATS
======================= */
$total_penilaian = count($penilaian_list);
$peserta_dinilai = count(array_unique(array_column($penilaian_list, 'id_peserta')));
$pelatih_aktif   = count(array_unique(array_column($penilaian_list, 'id_pelatih')));

/* =======================
   DATA FILTER DROPDOWN
======================= */
$peserta_list = query("SELECT id_peserta, nama_lengkap FROM peserta_didik ORDER BY nama_lengkap");
$pelatih_list = query("SELECT id_user, nama FROM user WHERE role='pelatih' ORDER BY nama");
$tahun_list   = query("SELECT DISTINCT YEAR(tanggal_penilaian) AS tahun FROM penilaian_kemampuan ORDER BY tahun DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penilaian Kemampuan</title>

    <style>
        @page { size: landscape; margin: 10mm; }
        * { box-sizing: border-box; }

        body {
            font-family: "Times New Roman", serif;
            font-size: 10px;
            background: #fff;
        }

        .container {
            width: 297mm;
            margin: auto;
            padding: 10mm;
        }

        /* ================= FILTER ================= */
        .filter-box {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 20px;
            background: #f9f9f9;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }

        .filter-group label {
            font-size: 11px;
            font-weight: bold;
            display: block;
            margin-bottom: 3px;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 5px;
            font-size: 11px;
        }

        .filter-actions {
            text-align: right;
            margin-top: 10px;
        }

        .btn-filter {
            padding: 6px 12px;
            background: #000;
            color: #fff;
            border: none;
            cursor: pointer;
        }

        .btn-reset {
            padding: 6px 12px;
            background: #ccc;
            color: #000;
            text-decoration: none;
            margin-left: 5px;
        }

/* ===== KOP SURAT ===== */
.kop {
    display: grid;
    grid-template-columns: 90px 1fr 90px; /* kiri | tengah | kanan */
    align-items: center;
    border-bottom: 3px solid #000;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.kop-logo {
    grid-column: 1;
    text-align: left;
}

.kop-logo img {
    width: 120px;
}

.kop-text {
    grid-column: 2;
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

.kop-text .email {
    color: #0047cc;
    font-weight: normal;
}
        /* ================= STATS ================= */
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

        .print-only { display: none; }

        /* ================= TABLE ================= */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            border: 1px solid #000;
            padding: 3px 4px;
            font-size: 8px;
        }

        th.group-header {
            background: #d9e2f3;
            font-size: 9px;
        }

        td.numeric {
            text-align: center;
            white-space: nowrap;
        }

        th {
            background: #f2f2f2;
            text-align: center;
        }
        
        /* ===== TANDA TANGAN ===== */
        .ttd {
            width: 100%;
            margin-top: 40px;
        }

        .ttd .kanan {
            width: 40%;
            float: right;
            text-align: center;
        }

        .ttd p {
            margin: 3px 0;
        }

        .nama-ttd {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
        }

        /* ================= PRINT ================= */
        @media print {
            .filter-box,
            .btn-print {
                display: none;
            }

            .screen-only { display: none; }
            .print-only  { display: block; }

            .stats-print p {
                margin: 3px 0;
            }
        }

        .btn-print {
            margin-bottom: 15px;
            padding: 8px 14px;
            background: #000;
            color: #fff;
            border: none;
            cursor: pointer;
        }
    </style>
</head>

<body>
<div class="container">

    <!-- FILTER -->
    <div class="filter-box">
        <form method="GET">
            <div class="filter-grid">

                <div class="filter-group">
                    <label>Peserta</label>
                    <select name="peserta">
                        <option value="all">Semua</option>
                        <?php foreach ($peserta_list as $ps): ?>
                            <option value="<?= $ps['id_peserta'] ?>" <?= $filter_peserta==$ps['id_peserta']?'selected':'' ?>>
                                <?= sanitize($ps['nama_lengkap']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Pelatih</label>
                    <select name="pelatih">
                        <option value="all">Semua</option>
                        <?php foreach ($pelatih_list as $pl): ?>
                            <option value="<?= $pl['id_user'] ?>" <?= $filter_pelatih==$pl['id_user']?'selected':'' ?>>
                                <?= sanitize($pl['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Bulan</label>
                    <select name="bulan">
                        <option value="">Semua</option>
                        <?php for ($i=1;$i<=12;$i++): ?>
                            <option value="<?= $i ?>" <?= $filter_bulan==$i?'selected':'' ?>>
                                <?= date('F', mktime(0,0,0,$i,1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tahun</label>
                    <select name="tahun">
                        <option value="">Semua</option>
                        <?php foreach ($tahun_list as $t): ?>
                            <option value="<?= $t['tahun'] ?>" <?= $filter_tahun==$t['tahun']?'selected':'' ?>>
                                <?= $t['tahun'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="start" value="<?= $filter_start ?>">
                </div>

                <div class="filter-group">
                    <label>Tanggal Akhir</label>
                    <input type="date" name="end" value="<?= $filter_end ?>">
                </div>

            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <a href="penilaian_pdf" class="btn-reset">Reset</a>
            </div>
        </form>
    </div>

    <!-- CETAK -->
    <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>

<div class="kop">
    <!-- KIRI: LOGO -->
    <div class="kop-logo">
        <img src="../../assets/gambar/logo_fs-31.png" alt="Logo FS 31">
    </div>

    <!-- TENGAH: IDENTITAS -->
    <div class="kop-text">
        <h1>FS 31 SOCCER SCHOOL</h1>
        <p>Sekretariat : Jl. Teuku Umar XI No. 3A, Kec. Tallo Kota Makassar</p>
        <p>
            Hp. 081332966841, 081527654553 &nbsp;|&nbsp;
            Email : <span class="email">fs31soccerschool@gmail.com</span>
        </p>
        <p>Akta Pendirian : No. 19 Tanggal 20 Maret 2019</p>
    </div>

    <!-- KANAN: SPACER (KOSONG, JANGAN DIHAPUS) -->
    <div></div>
</div>

    <!-- STATS -->
    <div class="stats screen-only">
        <div class="stat-box">Total Penilaian<br><strong><?= $total_penilaian ?></strong></div>
        <div class="stat-box">Peserta Dinilai<br><strong><?= $peserta_dinilai ?></strong></div>
        <div class="stat-box">Pelatih Aktif<br><strong><?= $pelatih_aktif ?></strong></div>
    </div>

    <div class="stats-print print-only">
        <p>Total Penilaian : <strong><?= $total_penilaian ?></strong></p>
        <p>Peserta Dinilai : <strong><?= $peserta_dinilai ?></strong></p>
        <p>Pelatih Aktif : <strong><?= $pelatih_aktif ?></strong></p>
    </div>

    <!-- TABLE -->
    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Peserta</th>
                <th rowspan="2">Pelatih</th>
                <th class="group-header" colspan="10">Teknik</th>
                <th class="group-header" colspan="10">Fisik</th>
                <th rowspan="2">Total</th>
                <th rowspan="2">Tanggal</th>
                <th rowspan="2">Catatan</th>
            </tr>
            <tr>
                <!-- Teknik sub-scores -->
                <th>Kontrol Bola</th>
                <th>Melewati Lawan</th>
                <th>Kelincahan Bola</th>
                <th>Umpan Pendek</th>
                <th>Umpan Panjang</th>
                <th>Timing</th>
                <th>Akurasi Tembakan</th>
                <th>Power</th>
                <th>Penyelesaian</th>
                <th style="background:#d9e2f3;"><strong>Sub</strong></th>
                <!-- Fisik sub-scores -->
                <th>Daya Tahan</th>
                <th>Pemulihan</th>
                <th>Konsistensi</th>
                <th>Sprint</th>
                <th>Akselerasi</th>
                <th>Kec. Bola</th>
                <th>Perubahan Arah</th>
                <th>Balance</th>
                <th>Reaksi</th>
                <th style="background:#d9e2f3;"><strong>Sub</strong></th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($penilaian_list)): ?>
            <tr>
                <td colspan="25" style="text-align:center;">Tidak ada data</td>
            </tr>
        <?php else: ?>
            <?php $no=1; foreach ($penilaian_list as $p): ?>
            <tr>
                <td class="numeric"><?= $no++ ?></td>
                <td><?= sanitize($p['nama_lengkap']) ?></td>
                <td><?= sanitize($p['nama_pelatih']) ?></td>
                <!-- Teknik sub-scores -->
                <td class="numeric"><?= $p['nilai_kontrol_bola'] !== null ? formatDesimal($p['nilai_kontrol_bola']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_melewati_lawan'] !== null ? formatDesimal($p['nilai_melewati_lawan']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_kelincahan_bola'] !== null ? formatDesimal($p['nilai_kelincahan_bola']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_umpan_pendek'] !== null ? formatDesimal($p['nilai_umpan_pendek']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_umpan_panjang'] !== null ? formatDesimal($p['nilai_umpan_panjang']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_timing'] !== null ? formatDesimal($p['nilai_timing']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_akurasi_tembakan'] !== null ? formatDesimal($p['nilai_akurasi_tembakan']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_power'] !== null ? formatDesimal($p['nilai_power']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_penyelesaian'] !== null ? formatDesimal($p['nilai_penyelesaian']) : '-' ?></td>
                <td class="numeric" style="background:#f0f4ff;"><strong><?= formatDesimal($p['skor_teknik']) ?></strong></td>
                <!-- Fisik sub-scores -->
                <td class="numeric"><?= $p['nilai_daya_tahan'] !== null ? formatDesimal($p['nilai_daya_tahan']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_pemulihan'] !== null ? formatDesimal($p['nilai_pemulihan']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_konsistensi'] !== null ? formatDesimal($p['nilai_konsistensi']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_sprint'] !== null ? formatDesimal($p['nilai_sprint']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_akselerasi'] !== null ? formatDesimal($p['nilai_akselerasi']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_kecepatan_bola'] !== null ? formatDesimal($p['nilai_kecepatan_bola']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_perubahan_arah'] !== null ? formatDesimal($p['nilai_perubahan_arah']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_balance'] !== null ? formatDesimal($p['nilai_balance']) : '-' ?></td>
                <td class="numeric"><?= $p['nilai_reaksi'] !== null ? formatDesimal($p['nilai_reaksi']) : '-' ?></td>
                <td class="numeric" style="background:#f0f4ff;"><strong><?= formatDesimal($p['skor_fisik']) ?></strong></td>
                <!-- Total -->
                <td class="numeric"><strong><?= formatDesimal($p['skor_total']) ?></strong></td>
                <td class="numeric"><?= $p['tgl_format'] ?></td>
                <td><?= $p['catatan'] ?: '-' ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    <!-- TANDA TANGAN -->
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
