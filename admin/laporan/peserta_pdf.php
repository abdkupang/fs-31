<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('admin');

/* =======================
   FILTER INPUT
======================= */
$filter_jk     = $_GET['jk'] ?? 'all';
$filter_kelas  = $_GET['kelas'] ?? 'all';
$filter_bulan  = $_GET['bulan'] ?? '';
$filter_tahun  = $_GET['tahun'] ?? '';
$filter_start  = $_GET['start'] ?? '';
$filter_end    = $_GET['end'] ?? '';

/* =======================
   QUERY DATA
======================= */
$sql = "
    SELECT p.*, k.nama_kelas, u.nama AS nama_wali
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    LEFT JOIN user u ON p.id_wali = u.id_user
    WHERE p.status = 'aktif'
";

$params = [];

if ($filter_jk !== 'all') {
    $sql .= " AND p.jenis_kelamin = ?";
    $params[] = $filter_jk;
}

if ($filter_kelas !== 'all') {
    $sql .= " AND p.id_kelas = ?";
    $params[] = $filter_kelas;
}

if (!empty($filter_bulan)) {
    $sql .= " AND MONTH(p.created_at) = ?";
    $params[] = $filter_bulan;
}

if (!empty($filter_tahun)) {
    $sql .= " AND YEAR(p.created_at) = ?";
    $params[] = $filter_tahun;
}

if (!empty($filter_start) && !empty($filter_end)) {
    $sql .= " AND DATE(p.created_at) BETWEEN ? AND ?";
    $params[] = $filter_start;
    $params[] = $filter_end;
}

$sql .= " ORDER BY p.nama_lengkap";
$peserta = query($sql, $params);

/* =======================
   FILTER DATA
======================= */
$kelas_list = query("SELECT * FROM kelas ORDER BY nama_kelas");
$tahun_list = query("SELECT DISTINCT YEAR(created_at) AS tahun FROM peserta_didik ORDER BY tahun DESC");

/* =======================
   STATS
======================= */
$total_peserta = count($peserta);
$total_laki = 0;
$total_perempuan = 0;
foreach ($peserta as $p) {
    if ($p['jenis_kelamin'] === 'L') $total_laki++;
    if ($p['jenis_kelamin'] === 'P') $total_perempuan++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Peserta - FS 31 Soccer School</title>
    <style>
        @page { size: landscape; margin: 8mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "Times New Roman", serif;
            font-size: 9px;
            color: #000;
            background: #fff;
        }

        .container {
            width: 297mm;
            margin: auto;
            padding: 8mm;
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

.kop-logo { text-align: left; }
.kop-logo img { width: 120px; }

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

.kop-text .email {
    color: #0047cc;
    font-weight: normal;
}

        /* ===== JUDUL ===== */
        .judul {
            text-align: center;
            margin: 25px 0 10px;
        }

        .judul h2 {
            font-size: 14px;
            text-decoration: underline;
            margin-bottom: 5px;
        }

        .judul p { font-size: 11px; }

        /* ===== STATS ===== */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 15px 0;
        }
        .stat-box {
            border: 1px solid #000;
            text-align: center;
            padding: 8px;
            font-size: 10px;
        }
        .print-only { display: none; }

        /* ===== TABEL ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table th, table td {
            border: 1px solid #000;
            padding: 2px 3px;
            font-size: 7px;
            vertical-align: middle;
        }

        table th {
            text-align: center;
            background: #f2f2f2;
            font-size: 7px;
            white-space: nowrap;
        }

        th.group-header {
            background: #d9e2f3;
            font-size: 8px;
        }

        td.center { text-align: center; }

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

        .ttd p { margin: 3px 0; }

        .nama-ttd {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
        }

        /* ===== PRINT ===== */
        .btn-print {
            margin-bottom: 20px;
            padding: 8px 16px;
            background: #000;
            color: #fff;
            border: none;
            cursor: pointer;
        }

        @media print {
            .filter-box, .btn-print { display: none; }
            .screen-only { display: none; }
            .print-only { display: block; }
            body { margin: 0; }
        }

        /* ===== FILTER BOX ===== */
        .filter-box {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 20px;
            background: #f9f9f9;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .filter-box h4 {
            margin: 0 0 10px;
            font-size: 13px;
            font-weight: bold;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px 15px;
            margin-bottom: 10px;
        }

        .filter-group label {
            display: block;
            font-size: 11px;
            margin-bottom: 3px;
            font-weight: bold;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 5px;
            font-size: 11px;
        }

        .filter-actions {
            margin-top: 10px;
            text-align: right;
        }

        .filter-actions button,
        .filter-actions a {
            padding: 6px 12px;
            font-size: 11px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn-filter { background: #000; color: #fff; }
        .btn-reset { background: #ccc; color: #000; margin-left: 5px; }
    </style>
</head>
<body>

<div class="container">

<!-- FILTER -->
<div class="filter-box">
<form method="GET">
    <h4>Filter Laporan Peserta</h4>
    <div class="filter-grid">

        <div class="filter-group">
            <label>Jenis Kelamin</label>
            <select name="jk">
                <option value="all">Semua</option>
                <option value="L" <?= $filter_jk=='L'?'selected':'' ?>>Laki-laki</option>
                <option value="P" <?= $filter_jk=='P'?'selected':'' ?>>Perempuan</option>
            </select>
        </div>

        <div class="filter-group">
            <label>Kelas</label>
            <select name="kelas">
                <option value="all">Semua</option>
                <?php foreach ($kelas_list as $k): ?>
                    <option value="<?= $k['id_kelas'] ?>" <?= $filter_kelas==$k['id_kelas']?'selected':'' ?>>
                        <?= sanitize($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>Bulan</label>
            <select name="bulan">
                <option value="">Semua</option>
                <?php for($i=1;$i<=12;$i++): ?>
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
                    <option value="<?= $t['tahun'] ?>" <?= ($filter_tahun == $t['tahun']) ? 'selected' : '' ?>>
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
        <button type="submit" class="btn-filter">🔍 Terapkan Filter</button>
        <a href="peserta_pdf" class="btn-reset">↺ Reset Filter</a>
    </div>

</form>
</div>

    <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>

<div class="kop">
    <div class="kop-logo">
        <img src="../../assets/gambar/logo_fs-31.png" alt="Logo FS 31">
    </div>
    <div class="kop-text">
        <h1>FS 31 SOCCER SCHOOL</h1>
        <p>Sekretariat : Jl. Teuku Umar XI No. 3A, Kec. Tallo Kota Makassar</p>
        <p>
            Hp. 081332966841, 081527654553 &nbsp;|&nbsp;
            Email : <span class="email">fs31soccerschool@gmail.com</span>
        </p>
        <p>Akta Pendirian : No. 19 Tanggal 20 Maret 2019</p>
    </div>
    <div></div>
</div>

    <!-- JUDUL -->
    <div class="judul">
        <h2>LAPORAN DATA PESERTA DIDIK</h2>
        <p>
        Periode:
        <?php
        if ($filter_start && $filter_end) {
            echo formatTanggalLengkap($filter_start).' - '.formatTanggalLengkap($filter_end);
        } elseif ($filter_bulan && $filter_tahun) {
            echo date('F', mktime(0,0,0,$filter_bulan,1)).' '.$filter_tahun;
        } elseif ($filter_tahun) {
            echo 'Tahun '.$filter_tahun;
        } else {
            echo 'Seluruh Data';
        }
        ?>
        </p>
    </div>

    <!-- STATS -->
    <div class="stats screen-only">
        <div class="stat-box">Total Peserta<br><strong><?= $total_peserta ?></strong></div>
        <div class="stat-box">Laki-laki<br><strong><?= $total_laki ?></strong></div>
        <div class="stat-box">Perempuan<br><strong><?= $total_perempuan ?></strong></div>
    </div>

    <div class="stats-print print-only">
        <p>Total Peserta : <strong><?= $total_peserta ?></strong> &nbsp;|&nbsp; Laki-laki : <strong><?= $total_laki ?></strong> &nbsp;|&nbsp; Perempuan : <strong><?= $total_perempuan ?></strong></p>
    </div>

    <!-- TABEL DATA -->
    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th class="group-header" colspan="11">Data Pribadi</th>
                <th class="group-header" colspan="2">Orang Tua</th>
                <th class="group-header" colspan="4">Pendidikan</th>
                <th class="group-header" colspan="6">Data Sepakbola</th>
            </tr>
            <tr>
                <!-- Data Pribadi -->
                <th>Nama Lengkap</th>
                <th>JK</th>
                <th>TTL</th>
                <th>Usia</th>
                <th>NISN</th>
                <th>NIK</th>
                <th>No. KK</th>
                <th>Agama</th>
                <th>Alamat</th>
                <th>No. HP</th>
                <th>Wali</th>
                <!-- Orang Tua -->
                <th>Nama Ayah</th>
                <th>Nama Ibu</th>
                <!-- Pendidikan -->
                <th>Asal SD</th>
                <th>Asal SMP</th>
                <th>Asal SMA</th>
                <th>Perg. Tinggi</th>
                <!-- Data Sepakbola -->
                <th>Kelas</th>
                <th>No. Pung.</th>
                <th>Posisi</th>
                <th>TB/BB</th>
                <th>Skor</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($peserta)): ?>
                <tr>
                    <td colspan="24" style="text-align:center;">Tidak ada data peserta</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($peserta as $p): ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <!-- Data Pribadi -->
                    <td><?= sanitize($p['nama_lengkap']) ?></td>
                    <td class="center"><?= !empty($p['jenis_kelamin']) ? $p['jenis_kelamin'] : '-' ?></td>
                    <td><?= !empty($p['tempat_lahir']) ? sanitize($p['tempat_lahir']) . ', ' . (!empty($p['tanggal_lahir']) ? date('d/m/Y', strtotime($p['tanggal_lahir'])) : '-') : '-' ?></td>
                    <td class="center"><?= $p['usia'] ?? '-' ?></td>
                    <td class="center"><?= !empty($p['nisn']) ? sanitize($p['nisn']) : '-' ?></td>
                    <td class="center"><?= !empty($p['nik']) ? sanitize($p['nik']) : '-' ?></td>
                    <td class="center"><?= !empty($p['no_kk']) ? sanitize($p['no_kk']) : '-' ?></td>
                    <td class="center"><?= !empty($p['agama']) ? sanitize($p['agama']) : '-' ?></td>
                    <td><?= !empty($p['alamat']) ? sanitize($p['alamat']) : '-' ?></td>
                    <td class="center"><?= !empty($p['no_hp']) ? sanitize($p['no_hp']) : '-' ?></td>
                    <td><?= !empty($p['nama_wali']) ? sanitize($p['nama_wali']) : '-' ?></td>
                    <!-- Orang Tua -->
                    <td><?= !empty($p['nama_ayah']) ? sanitize($p['nama_ayah']) : '-' ?></td>
                    <td><?= !empty($p['nama_ibu']) ? sanitize($p['nama_ibu']) : '-' ?></td>
                    <!-- Pendidikan -->
                    <td><?= !empty($p['asal_sd']) ? sanitize($p['asal_sd']) : '-' ?></td>
                    <td><?= !empty($p['asal_smp']) ? sanitize($p['asal_smp']) : '-' ?></td>
                    <td><?= !empty($p['asal_sma']) ? sanitize($p['asal_sma']) : '-' ?></td>
                    <td><?= !empty($p['perguruan_tinggi']) ? sanitize($p['perguruan_tinggi']) : '-' ?></td>
                    <!-- Data Sepakbola -->
                    <td class="center"><?= !empty($p['nama_kelas']) ? sanitize($p['nama_kelas']) : '-' ?></td>
                    <td class="center"><?= !empty($p['no_punggung']) ? sanitize($p['no_punggung']) : '-' ?></td>
                    <td class="center"><?= !empty($p['posisi']) ? sanitize($p['posisi']) : '-' ?></td>
                    <td class="center"><?= ($p['tinggi_badan'] ? $p['tinggi_badan'].'cm' : '-') . ' / ' . ($p['berat_badan'] ? $p['berat_badan'].'kg' : '-') ?></td>
                    <td class="center"><?= $p['skor_kemampuan'] ? formatDesimal($p['skor_kemampuan']) : '-' ?></td>
                    <td class="center"><?= ucfirst($p['status']) ?></td>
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
