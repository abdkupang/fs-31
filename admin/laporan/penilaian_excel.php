<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$penilaian = query("
    SELECT pk.*, p.nama_lengkap, u.nama as nama_pelatih
    FROM penilaian_kemampuan pk
    INNER JOIN peserta_didik p ON pk.id_peserta = p.id_peserta
    INNER JOIN user u ON pk.id_pelatih = u.id_user
    ORDER BY pk.tanggal_penilaian DESC
");

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Title
$sheet->setCellValue('A1', 'FS 31 SOCCER SCHOOL - Laporan Penilaian Kemampuan');
$sheet->mergeCells('A1:Y1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet->setCellValue('A2', 'Generated: ' . formatTanggalLengkap(date('Y-m-d')));
$sheet->mergeCells('A2:Y2');

// Group headers (row 4)
$sheet->setCellValue('A4', 'No');
$sheet->mergeCells('A4:A5');
$sheet->setCellValue('B4', 'Peserta');
$sheet->mergeCells('B4:B5');
$sheet->setCellValue('C4', 'Pelatih');
$sheet->mergeCells('C4:C5');

$sheet->setCellValue('D4', 'TEKNIK');
$sheet->mergeCells('D4:M4');

$sheet->setCellValue('N4', 'FISIK');
$sheet->mergeCells('N4:W4');

$sheet->setCellValue('X4', 'Total');
$sheet->mergeCells('X4:X5');
$sheet->setCellValue('Y4', 'Tanggal');
$sheet->mergeCells('Y4:Y5');
$sheet->setCellValue('Z4', 'Catatan');
$sheet->mergeCells('Z4:Z5');

// Sub-headers (row 5)
$teknikHeaders = ['Kontrol Bola', 'Melewati Lawan', 'Kelincahan Bola', 'Umpan Pendek', 'Umpan Panjang', 'Timing', 'Akurasi Tembakan', 'Power', 'Penyelesaian', 'Skor Teknik'];
$fisikHeaders = ['Daya Tahan', 'Pemulihan', 'Konsistensi', 'Sprint', 'Akselerasi', 'Kec. Bola', 'Perubahan Arah', 'Balance', 'Reaksi', 'Skor Fisik'];

$col = 'D';
foreach ($teknikHeaders as $h) {
    $sheet->setCellValue($col . '5', $h);
    $col++;
}
foreach ($fisikHeaders as $h) {
    $sheet->setCellValue($col . '5', $h);
    $col++;
}

// Style headers
$sheet->getStyle('A4:Z5')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle('A4:Z5')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF003366');
$sheet->getStyle('A4:Z5')->getAlignment()->setHorizontal('center')->setVertical('center');

// Teknik group color
$sheet->getStyle('D4:M4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF1F4E79');
// Fisik group color
$sheet->getStyle('N4:W4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF2E75B6');

// Data rows
$row = 6;
$no = 1;
foreach ($penilaian as $p) {
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, sanitize($p['nama_lengkap']));
    $sheet->setCellValue('C' . $row, sanitize($p['nama_pelatih']));

    // Teknik sub-scores
    $teknikFields = ['nilai_kontrol_bola', 'nilai_melewati_lawan', 'nilai_kelincahan_bola', 'nilai_umpan_pendek', 'nilai_umpan_panjang', 'nilai_timing', 'nilai_akurasi_tembakan', 'nilai_power', 'nilai_penyelesaian'];
    $col = 'D';
    foreach ($teknikFields as $field) {
        $val = $p[$field] !== null ? formatDesimal($p[$field]) : '-';
        $sheet->setCellValue($col . $row, $val);
        $col++;
    }
    // Skor Teknik subtotal
    $sheet->setCellValue('M' . $row, formatDesimal($p['skor_teknik']));

    // Fisik sub-scores
    $fisikFields = ['nilai_daya_tahan', 'nilai_pemulihan', 'nilai_konsistensi', 'nilai_sprint', 'nilai_akselerasi', 'nilai_kecepatan_bola', 'nilai_perubahan_arah', 'nilai_balance', 'nilai_reaksi'];
    $col = 'N';
    foreach ($fisikFields as $field) {
        $val = $p[$field] !== null ? formatDesimal($p[$field]) : '-';
        $sheet->setCellValue($col . $row, $val);
        $col++;
    }
    // Skor Fisik subtotal
    $sheet->setCellValue('W' . $row, formatDesimal($p['skor_fisik']));

    // Total, Date, Notes
    $sheet->setCellValue('X' . $row, formatDesimal($p['skor_total']));
    $sheet->setCellValue('Y' . $row, formatTanggal($p['tanggal_penilaian']));
    $sheet->setCellValue('Z' . $row, sanitize($p['catatan']));
    $row++;
}

// Subtotal columns highlighted
$lastDataRow = $row - 1;
if ($lastDataRow >= 6) {
    $sheet->getStyle('M6:M' . $lastDataRow)->getFont()->setBold(true);
    $sheet->getStyle('W6:W' . $lastDataRow)->getFont()->setBold(true);
    $sheet->getStyle('X6:X' . $lastDataRow)->getFont()->setBold(true);
}

// Auto width
foreach (range('A', 'Z') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Laporan_Penilaian_' . date('Y-m-d') . '.xlsx"');
$writer->save('php://output');
?>
