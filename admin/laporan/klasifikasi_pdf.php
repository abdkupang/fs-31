<?php
session_start();

require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireRole('admin');

/* =======================
   FILTER INPUT
======================= */
$filter_cluster   = $_GET['cluster'] ?? 'all';
$filter_validasi  = $_GET['validasi'] ?? 'all';
$filter_bulan     = $_GET['bulan'] ?? '';
$filter_tahun     = $_GET['tahun'] ?? '';
$filter_start     = $_GET['start'] ?? '';
$filter_end       = $_GET['end'] ?? '';

/* =======================
   QUERY DATA
======================= */
$sql = "
    SELECT 
        h.id_hasil,
        h.id_peserta,
        h.cluster,
        h.cluster_name,
        h.jarak_ke_centroid,
        h.skor_kemampuan,
        h.validasi,
        h.usia,
        h.tanggal_klasifikasi,
        p.nama_lengkap,
        k.nama_kelas,
        GROUP_CONCAT(pk.catatan SEPARATOR ' | ') AS catatan
    FROM hasil_klasifikasi h
    INNER JOIN peserta_didik p ON h.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON h.cluster = k.id_kelas
    LEFT JOIN penilaian_kemampuan pk 
        ON h.id_peserta = pk.id_peserta 
        AND pk.catatan IS NOT NULL 
        AND pk.catatan != ''
    WHERE 1=1
";

$params = [];

if ($filter_cluster !== 'all') {
    $sql .= " AND h.cluster = ?";
    $params[] = $filter_cluster;
}

if ($filter_validasi !== 'all') {
    $sql .= " AND h.validasi = ?";
    $params[] = $filter_validasi;
}

if (!empty($filter_start) && !empty($filter_end)) {
    $sql .= " AND DATE(h.tanggal_klasifikasi) BETWEEN ? AND ?";
    $params[] = $filter_start;
    $params[] = $filter_end;
} else {
    if (!empty($filter_bulan)) {
        $sql .= " AND MONTH(h.tanggal_klasifikasi) = ?";
        $params[] = $filter_bulan;
    }
    if (!empty($filter_tahun)) {
        $sql .= " AND YEAR(h.tanggal_klasifikasi) = ?";
        $params[] = $filter_tahun;
    }
}

$sql .= " GROUP BY h.id_hasil
          ORDER BY h.cluster, p.nama_lengkap";

$klasifikasi_list = query($sql, $params) ?: [];

/* =======================
   STATS
======================= */
$stats = query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN validasi IN ('tepat','tidak_tepat') THEN 1 ELSE 0 END) AS sudah_validasi,
        SUM(CASE WHEN validasi = 'belum' THEN 1 ELSE 0 END) AS belum_validasi
    FROM hasil_klasifikasi
");

$stats            = $stats ? $stats[0] : ['total'=>0,'sudah_validasi'=>0,'belum_validasi'=>0];
$persen_validasi  = $stats['total'] > 0 
                    ? round(($stats['sudah_validasi'] / $stats['total']) * 100, 1) 
                    : 0;

/* =======================
   FILTER DATA
======================= */
$cluster_list = query("SELECT DISTINCT cluster FROM hasil_klasifikasi ORDER BY cluster");
$tahun_list   = query("SELECT DISTINCT YEAR(tanggal_klasifikasi) AS tahun FROM hasil_klasifikasi ORDER BY tahun DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil Klasifikasi</title>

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
            margin-bottom: 3px;
            display: block;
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
            background: #000;
            color: #fff;
            border: none;
            padding: 6px 12px;
            cursor: pointer;
        }

        .btn-reset {
            background: #ccc;
            color: #000;
            padding: 6px 12px;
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

        .print-only {
            display: none;
        }

        /* ================= TABLE ================= */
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

            .screen-only {
                display: none;
            }

            .print-only {
                display: block;
            }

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
                    <label>Cluster</label>
                    <select name="cluster">
                        <option value="all">Semua</option>
                        <?php foreach ($cluster_list as $c): ?>
                            <option value="<?= $c['cluster'] ?>" <?= $filter_cluster==$c['cluster']?'selected':'' ?>>
                                C<?= $c['cluster'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Status Validasi</label>
                    <select name="validasi">
                        <option value="all">Semua</option>
                        <option value="tepat" <?= $filter_validasi=='tepat'?'selected':'' ?>>Tepat</option>
                        <option value="tidak_tepat" <?= $filter_validasi=='tidak_tepat'?'selected':'' ?>>Tidak Tepat</option>
                        <option value="belum" <?= $filter_validasi=='belum'?'selected':'' ?>>Belum</option>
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
                <button class="btn-filter">Terapkan Filter</button>
                <a href="klasifikasi_pdf" class="btn-reset">Reset</a>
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
        <div class="stat-box">Total Peserta<br><strong><?= $stats['total'] ?></strong></div>
        <div class="stat-box">Sudah Validasi<br><strong><?= $stats['sudah_validasi'] ?></strong></div>
        <div class="stat-box">Belum Validasi<br><strong><?= $stats['belum_validasi'] ?></strong></div>
    </div>

    <div class="stats-print print-only">
        <p>Total Peserta Diklasifikasi : <strong><?= $stats['total'] ?></strong></p>
        <p>Sudah Divalidasi : <strong><?= $stats['sudah_validasi'] ?></strong></p>
        <p>Belum Divalidasi : <strong><?= $stats['belum_validasi'] ?></strong></p>
        <p>Persentase Validasi : <strong><?= $persen_validasi ?>%</strong></p>
    </div>

    <!-- TABLE -->
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Peserta</th>
                <th>Usia</th>
                <th>Cluster</th>
                <th>Jarak</th>
                <th>Skor</th>
                <th>Validasi</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($klasifikasi_list)): ?>
            <tr>
                <td colspan="8" style="text-align:center;">Tidak ada data</td>
            </tr>
        <?php else: ?>
            <?php $no=1; foreach ($klasifikasi_list as $k): ?>
            <tr>
                <td style="text-align:center;"><?= $no++ ?></td>
                <td><?= sanitize($k['nama_lengkap']) ?></td>
                <td style="text-align:center;"><?= (int)$k['usia'] ?></td>
                <td style="text-align:center;">C<?= $k['cluster'] ?></td>
                <td style="text-align:center;"><?= formatDesimal($k['jarak_ke_centroid'],4) ?></td>
                <td style="text-align:center;"><?= formatDesimal($k['skor_kemampuan'],2) ?></td>
                <td style="text-align:center;"><?= ucfirst(str_replace('_',' ',$k['validasi'])) ?></td>
                <td><?= $k['catatan'] ?: '-' ?></td>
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
