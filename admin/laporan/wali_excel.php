<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$wali_list = query("
    SELECT u.*, COUNT(p.id_peserta) as jumlah_anak
    FROM user u
    LEFT JOIN peserta_didik p ON u.id_user = p.id_wali AND p.status = 'aktif'
    WHERE u.role = 'wali'
    GROUP BY u.id_user
    ORDER BY u.nama
");

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setCellValue('A1', 'FS 31 SOCCER SCHOOL - Laporan Wali & Peserta Didik');
$sheet->mergeCells('A1:E1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet->setCellValue('A2', 'Generated: ' . formatTanggalLengkap(date('Y-m-d')));
$sheet->mergeCells('A2:E2');

$headers = ['No', 'Nama Wali', 'Username', 'No. HP', 'Jumlah Anak'];
$sheet->fromArray($headers, NULL, 'A4');
$sheet->getStyle('A4:E4')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle('A4:E4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF003366');

$row = 5;
$no = 1;
foreach ($wali_list as $w) {
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, sanitize($w['nama']));
    $sheet->setCellValue('C' . $row, sanitize($w['username']));
    $sheet->setCellValue('D' . $row, $w['no_hp'] ? sanitize($w['no_hp']) : '-');
    $sheet->setCellValue('E' . $row, $w['jumlah_anak']);
    $row++;
    
    // Tambah anak di bawah
    $anak = query("
        SELECT p.nama_lengkap, p.usia, k.nama_kelas
        FROM peserta_didik p
        LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
        WHERE p.id_wali = ? AND p.status = 'aktif'
        ORDER BY p.nama_lengkap
    ", [$w['id_user']]);
    
    if (!empty($anak)) {
        $sheet->setCellValue('A' . $row, '');
        $sheet->setCellValue('B' . $row, 'Daftar Anak:');
        $sheet->getStyle('B' . $row)->getFont()->setItalic(true)->setSize(9);
        $row++;
        
        $anak_no = 1;
        foreach ($anak as $a) {
            $sheet->setCellValue('A' . $row, '');
            $sheet->setCellValue('B' . $row, $anak_no . '. ' . sanitize($a['nama_lengkap']) . ' (' . $a['usia'] . ' tahun)');
            $sheet->setCellValue('C' . $row, $a['nama_kelas'] ? sanitize($a['nama_kelas']) : '-');
            $sheet->getStyle('B' . $row . ':C' . $row)->getFont()->setSize(9);
            $row++;
            $anak_no++;
        }
        $row++; // Spasi
    }
}

$sheet->getColumnDimension('A')->setAutoSize(true);
$sheet->getColumnDimension('B')->setAutoSize(true);
$sheet->getColumnDimension('C')->setAutoSize(true);
$sheet->getColumnDimension('D')->setAutoSize(true);
$sheet->getColumnDimension('E')->setAutoSize(true);

$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Laporan_Wali_' . date('Y-m-d') . '.xlsx"');
$writer->save('php://output');
?>
