<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

$id_peserta = $_GET['id'] ?? 0;

$peserta = query("
    SELECT p.*, k.nama_kelas, k.kategori, k.rentang_usia,
           u.nama AS nama_wali, u.no_hp AS hp_wali
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    LEFT JOIN user u ON p.id_wali = u.id_user
    WHERE p.id_peserta = ?
", [$id_peserta]);

if (empty($peserta)) {
    die('Peserta tidak ditemukan');
}
$peserta = $peserta[0];

$penilaian = query("
    SELECT pn.*, u.nama AS nama_pelatih
    FROM penilaian_kemampuan pn
    LEFT JOIN user u ON pn.id_pelatih = u.id_user
    WHERE pn.id_peserta = ?
    ORDER BY pn.tanggal_penilaian DESC
", [$id_peserta]);

// Helpers
function v($val) { return !empty($val) ? $val : '-'; }

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Data Peserta');

// Column widths
$sheet->getColumnDimension('A')->setWidth(5);
$sheet->getColumnDimension('B')->setWidth(25);
$sheet->getColumnDimension('C')->setWidth(40);
$sheet->getColumnDimension('D')->setWidth(20);

// Header styles
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E293B']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
];

$labelStyle = [
    'font' => ['bold' => true, 'size' => 11],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF5F5F5']],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
];

$valueStyle = [
    'font' => ['size' => 11],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
];

// Title
$sheet->setCellValue('A1', 'FS 31 SOCCER SCHOOL');
$sheet->mergeCells('A1:D1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', 'FORMULIR DATA PESERTA DIDIK');
$sheet->mergeCells('A2:D2');
$sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13);
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$row = 4;

// Helper function to add a section
function addSection($sheet, &$row, $title, $data, $headerStyle, $labelStyle, $valueStyle) {
    $sheet->setCellValue("A{$row}", $title);
    $sheet->mergeCells("A{$row}:D{$row}");
    $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($headerStyle);
    $row++;

    foreach ($data as $label => $value) {
        $sheet->setCellValue("B{$row}", $label);
        $sheet->getStyle("B{$row}")->applyFromArray($labelStyle);

        if (in_array($label, ['NISN', 'NIK', 'No. Kartu Keluarga', 'No. HP / WA'])) {
            $sheet->setCellValueExplicit("C{$row}", $value, DataType::TYPE_STRING);
        } else {
            $sheet->setCellValue("C{$row}", $value);
        }
        $sheet->mergeCells("C{$row}:D{$row}");
        $sheet->getStyle("C{$row}:D{$row}")->applyFromArray($valueStyle);
        $row++;
    }
    $row++; // spacer
}

// A. DATA PRIBADI
$jk = '-';
if ($peserta['jenis_kelamin'] === 'L') $jk = 'Laki-laki';
elseif ($peserta['jenis_kelamin'] === 'P') $jk = 'Perempuan';

$ttl = v($peserta['tempat_lahir']);
if (!empty($peserta['tanggal_lahir'])) {
    $ttl .= ', ' . formatTanggalLengkap($peserta['tanggal_lahir']);
}

addSection($sheet, $row, 'A. DATA PRIBADI', [
    'Nama Lengkap' => v($peserta['nama_lengkap']),
    'NISN' => v($peserta['nisn']),
    'NIK' => v($peserta['nik']),
    'No. Kartu Keluarga' => v($peserta['no_kk']),
    'Tempat, Tanggal Lahir' => $ttl,
    'Usia' => $peserta['usia'] ? $peserta['usia'] . ' Tahun' : '-',
    'Jenis Kelamin' => $jk,
    'Agama' => v($peserta['agama']),
    'Alamat' => v($peserta['alamat']),
    'No. HP / WA' => v($peserta['no_hp']),
], $headerStyle, $labelStyle, $valueStyle);

// B. DATA ORANG TUA
$orangtua = [
    'Nama Ayah' => v($peserta['nama_ayah']),
    'Nama Ibu' => v($peserta['nama_ibu']),
];
if (!empty($peserta['nama_wali'])) {
    $wali = sanitize($peserta['nama_wali']);
    if (!empty($peserta['hp_wali'])) $wali .= ' (HP: ' . $peserta['hp_wali'] . ')';
    $orangtua['Wali Terdaftar'] = $wali;
}
addSection($sheet, $row, 'B. DATA ORANG TUA / WALI', $orangtua, $headerStyle, $labelStyle, $valueStyle);

// C. RIWAYAT PENDIDIKAN
addSection($sheet, $row, 'C. RIWAYAT PENDIDIKAN', [
    'Asal SD / MI' => v($peserta['asal_sd']),
    'Asal SMP / MTs' => v($peserta['asal_smp']),
    'Asal SMA / MA' => v($peserta['asal_sma']),
    'Perguruan Tinggi' => v($peserta['perguruan_tinggi']),
], $headerStyle, $labelStyle, $valueStyle);

// D. DATA SEPAK BOLA
$kelas = v($peserta['nama_kelas']);
if (!empty($peserta['rentang_usia'])) $kelas .= ' (' . $peserta['rentang_usia'] . ')';

addSection($sheet, $row, 'D. DATA SEPAK BOLA', [
    'Kelas' => $kelas,
    'No. Punggung' => v($peserta['no_punggung']),
    'Posisi' => v($peserta['posisi']),
    'Tinggi Badan' => $peserta['tinggi_badan'] ? $peserta['tinggi_badan'] . ' cm' : '-',
    'Berat Badan' => $peserta['berat_badan'] ? $peserta['berat_badan'] . ' kg' : '-',
    'Skor Kemampuan' => $peserta['skor_kemampuan'] ? formatDesimal($peserta['skor_kemampuan']) : '-',
    'Status' => ucfirst($peserta['status'] ?? '-'),
    'Pengalaman Kompetisi' => v($peserta['pengalaman_kompetisi']),
], $headerStyle, $labelStyle, $valueStyle);

// E. RIWAYAT PENILAIAN
if (!empty($penilaian)) {
    $sheet->setCellValue("A{$row}", 'E. RIWAYAT PENILAIAN KEMAMPUAN');
    $sheet->mergeCells("A{$row}:D{$row}");
    $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($headerStyle);
    $row++;

    // Table headers
    $penHeaders = ['No', 'Tanggal', 'Pelatih', 'Teknik', 'Fisik', 'Total', 'Catatan'];
    $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];

    // Expand columns for penilaian
    $sheet->getColumnDimension('E')->setWidth(12);
    $sheet->getColumnDimension('F')->setWidth(12);
    $sheet->getColumnDimension('G')->setWidth(25);

    foreach ($cols as $i => $col) {
        $sheet->setCellValue("{$col}{$row}", $penHeaders[$i]);
        $sheet->getStyle("{$col}{$row}")->applyFromArray($labelStyle);
        $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
    $row++;

    $no = 1;
    foreach ($penilaian as $n) {
        $sheet->setCellValue("A{$row}", $no++);
        $sheet->setCellValue("B{$row}", formatTanggal($n['tanggal_penilaian']));
        $sheet->setCellValue("C{$row}", sanitize($n['nama_pelatih']));
        $sheet->setCellValue("D{$row}", formatDesimal($n['skor_teknik']));
        $sheet->setCellValue("E{$row}", formatDesimal($n['skor_fisik']));
        $sheet->setCellValue("F{$row}", formatDesimal($n['skor_total']));
        $sheet->setCellValue("G{$row}", $n['catatan'] ?: '-');

        foreach ($cols as $col) {
            $sheet->getStyle("{$col}{$row}")->applyFromArray($valueStyle);
            if (in_array($col, ['A', 'D', 'E', 'F'])) {
                $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }
        $row++;
    }
}

// Download
$nama_file = preg_replace('/[^A-Za-z0-9_\-]/', '_', $peserta['nama_lengkap']);
$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Data_Peserta_' . $nama_file . '.xlsx"');
$writer->save('php://output');
?>
