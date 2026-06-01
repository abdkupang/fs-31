<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$metrik = query("SELECT * FROM metrik_evaluasi ORDER BY id_metrik DESC LIMIT 1");
$metrik = !empty($metrik) ? $metrik[0] : null;

$total = countRows('hasil_klasifikasi');
$tepat = countRows('hasil_klasifikasi', "validasi = 'tepat'");
$tidak_tepat = countRows('hasil_klasifikasi', "validasi = 'tidak_tepat'");
$belum = countRows('hasil_klasifikasi', "validasi = 'belum'");
$akurasi = $total > 0 ? ($tepat / $total) * 100 : 0;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setCellValue('A1', 'FS 31 SOCCER SCHOOL - Laporan Akurasi & Validasi Klasifikasi');
$sheet->mergeCells('A1:B1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet->setCellValue('A2', 'Generated: ' . formatTanggalLengkap(date('Y-m-d')));
$sheet->mergeCells('A2:B2');

$sheet->setCellValue('A4', 'METRIK EVALUASI');
$sheet->getStyle('A4')->getFont()->setBold(true)->setSize(12);

if ($metrik) {
    $sheet->setCellValue('A5', 'Silhouette Score');
    $sheet->setCellValue('B5', formatDesimal($metrik['silhouette_score'], 3));
    
    $sheet->setCellValue('A6', 'Davies-Bouldin Index');
    $sheet->setCellValue('B6', formatDesimal($metrik['davies_bouldin_index'], 3));
    
    $sheet->setCellValue('A7', 'Jumlah Iterasi');
    $sheet->setCellValue('B7', $metrik['jumlah_iterasi']);
}

$sheet->setCellValue('A10', 'PROGRESS VALIDASI');
$sheet->getStyle('A10')->getFont()->setBold(true)->setSize(12);

$sheet->setCellValue('A11', 'Total Peserta');
$sheet->setCellValue('B11', $total);

$sheet->setCellValue('A12', 'Tepat');
$sheet->setCellValue('B12', $tepat . ' (' . ($total > 0 ? number_format($tepat/$total*100, 1) : 0) . '%)');

$sheet->setCellValue('A13', 'Tidak Tepat');
$sheet->setCellValue('B13', $tidak_tepat . ' (' . ($total > 0 ? number_format($tidak_tepat/$total*100, 1) : 0) . '%)');

$sheet->setCellValue('A14', 'Belum Divalidasi');
$sheet->setCellValue('B14', $belum . ' (' . ($total > 0 ? number_format($belum/$total*100, 1) : 0) . '%)');

$sheet->setCellValue('A17', 'AKURASI PENEMPATAN');
$sheet->getStyle('A17')->getFont()->setBold(true)->setSize(12);

$sheet->setCellValue('A18', 'Akurasi');
$sheet->setCellValue('B18', formatDesimal($akurasi) . '%');

$sheet->setCellValue('A19', 'Status');
$sheet->setCellValue('B19', $akurasi >= 85 ? 'Memenuhi Target' : 'Belum Memenuhi Target');

$sheet->getColumnDimension('A')->setAutoSize(true);
$sheet->getColumnDimension('B')->setAutoSize(true);

$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Laporan_Akurasi_' . date('Y-m-d') . '.xlsx"');
$writer->save('php://output');
?>
