<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$peserta = query("
    SELECT p.*, k.nama_kelas, u.nama AS nama_wali
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    LEFT JOIN user u ON p.id_wali = u.id_user
    WHERE p.status = 'aktif'
    ORDER BY p.nama_lengkap
");

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Title
$sheet->setCellValue('A1', 'FS 31 SOCCER SCHOOL - Laporan Data Peserta Didik');
$sheet->mergeCells('A1:X1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet->setCellValue('A2', 'Generated: ' . formatTanggalLengkap(date('Y-m-d')));
$sheet->mergeCells('A2:X2');

// Group headers (row 4)
$sheet->setCellValue('A4', 'No');
$sheet->mergeCells('A4:A5');

$sheet->setCellValue('B4', 'DATA PRIBADI');
$sheet->mergeCells('B4:L4');

$sheet->setCellValue('M4', 'ORANG TUA');
$sheet->mergeCells('M4:N4');

$sheet->setCellValue('O4', 'PENDIDIKAN');
$sheet->mergeCells('O4:R4');

$sheet->setCellValue('S4', 'DATA SEPAKBOLA');
$sheet->mergeCells('S4:X4');

// Sub-headers (row 5)
$subHeaders = [
    'B' => 'Nama Lengkap',
    'C' => 'JK',
    'D' => 'Tempat Lahir',
    'E' => 'Tanggal Lahir',
    'F' => 'Usia',
    'G' => 'NISN',
    'H' => 'NIK',
    'I' => 'No. KK',
    'J' => 'Agama',
    'K' => 'Alamat',
    'L' => 'No. HP',
    'M' => 'Nama Ayah',
    'N' => 'Nama Ibu',
    'O' => 'Asal SD',
    'P' => 'Asal SMP',
    'Q' => 'Asal SMA',
    'R' => 'Perguruan Tinggi',
    'S' => 'Kelas',
    'T' => 'No. Punggung',
    'U' => 'Posisi',
    'V' => 'Tinggi Badan (cm)',
    'W' => 'Berat Badan (kg)',
    'X' => 'Skor Kemampuan',
];

foreach ($subHeaders as $col => $label) {
    $sheet->setCellValue($col . '5', $label);
}

// Style headers
$sheet->getStyle('A4:X5')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle('A4:X5')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF003366');
$sheet->getStyle('A4:X5')->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);

// Group colors
$sheet->getStyle('B4:L4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF1F4E79');
$sheet->getStyle('M4:N4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF2E75B6');
$sheet->getStyle('O4:R4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF548235');
$sheet->getStyle('S4:X4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFC00000');

// Data rows
$row = 6;
$no = 1;
foreach ($peserta as $p) {
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, sanitize($p['nama_lengkap']));
    $sheet->setCellValue('C' . $row, !empty($p['jenis_kelamin']) ? $p['jenis_kelamin'] : '-');
    $sheet->setCellValue('D' . $row, !empty($p['tempat_lahir']) ? sanitize($p['tempat_lahir']) : '-');
    $sheet->setCellValue('E' . $row, !empty($p['tanggal_lahir']) ? date('d/m/Y', strtotime($p['tanggal_lahir'])) : '-');
    $sheet->setCellValue('F' . $row, $p['usia'] ?? '-');
    $sheet->setCellValueExplicit('G' . $row, !empty($p['nisn']) ? $p['nisn'] : '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('H' . $row, !empty($p['nik']) ? $p['nik'] : '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('I' . $row, !empty($p['no_kk']) ? $p['no_kk'] : '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('J' . $row, !empty($p['agama']) ? sanitize($p['agama']) : '-');
    $sheet->setCellValue('K' . $row, !empty($p['alamat']) ? sanitize($p['alamat']) : '-');
    $sheet->setCellValueExplicit('L' . $row, !empty($p['no_hp']) ? $p['no_hp'] : '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValue('M' . $row, !empty($p['nama_ayah']) ? sanitize($p['nama_ayah']) : '-');
    $sheet->setCellValue('N' . $row, !empty($p['nama_ibu']) ? sanitize($p['nama_ibu']) : '-');
    $sheet->setCellValue('O' . $row, !empty($p['asal_sd']) ? sanitize($p['asal_sd']) : '-');
    $sheet->setCellValue('P' . $row, !empty($p['asal_smp']) ? sanitize($p['asal_smp']) : '-');
    $sheet->setCellValue('Q' . $row, !empty($p['asal_sma']) ? sanitize($p['asal_sma']) : '-');
    $sheet->setCellValue('R' . $row, !empty($p['perguruan_tinggi']) ? sanitize($p['perguruan_tinggi']) : '-');
    $sheet->setCellValue('S' . $row, !empty($p['nama_kelas']) ? sanitize($p['nama_kelas']) : '-');
    $sheet->setCellValue('T' . $row, !empty($p['no_punggung']) ? sanitize($p['no_punggung']) : '-');
    $sheet->setCellValue('U' . $row, !empty($p['posisi']) ? sanitize($p['posisi']) : '-');
    $sheet->setCellValue('V' . $row, $p['tinggi_badan'] ?? '-');
    $sheet->setCellValue('W' . $row, $p['berat_badan'] ?? '-');
    $sheet->setCellValue('X' . $row, $p['skor_kemampuan'] ? formatDesimal($p['skor_kemampuan']) : '-');
    $row++;
}

// Auto width
foreach (range('A', 'X') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Download
$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Laporan_Peserta_' . date('Y-m-d') . '.xlsx"');
$writer->save('php://output');
?>
