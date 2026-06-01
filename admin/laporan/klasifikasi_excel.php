<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../vendor/autoload.php';

requireRole('admin');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$hasil = query("
    SELECT h.*, p.nama_lengkap, p.usia, k.nama_kelas
    FROM hasil_klasifikasi h
    INNER JOIN peserta_didik p ON h.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON h.cluster = k.id_kelas
    ORDER BY h.cluster, p.nama_lengkap
");

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setCellValue('A1', 'FS 31 SOCCER SCHOOL - Laporan Hasil Klasifikasi K-Means');
$sheet->mergeCells('A1:H1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet->setCellValue('A2', 'Generated: ' . formatTanggalLengkap(date('Y-m-d')));
$sheet->mergeCells('A2:H2');

$headers = ['No', 'Peserta', 'Usia', 'Skor', 'Cluster', 'Nama Cluster', 'Jarak Centroid', 'Validasi'];
$sheet->fromArray($headers, NULL, 'A4');
$sheet->getStyle('A4:H4')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle('A4:H4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF003366');

$row = 5;
$no = 1;
foreach ($hasil as $h) {
    $validasi_text = $h['validasi'] == 'tepat' ? 'Tepat' : ($h['validasi'] == 'tidak_tepat' ? 'Tidak Tepat' : 'Belum');
    
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, sanitize($h['nama_lengkap']));
    $sheet->setCellValue('C' . $row, $h['usia']);
    $sheet->setCellValue('D' . $row, formatDesimal($h['skor_kemampuan']));
    $sheet->setCellValue('E' . $row, $h['cluster']);
    $sheet->setCellValue('F' . $row, sanitize($h['cluster_name']));
    $sheet->setCellValue('G' . $row, formatDesimal($h['jarak_ke_centroid']));
    $sheet->setCellValue('H' . $row, $validasi_text);
    $row++;
}

foreach (range('A', 'H') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Laporan_Klasifikasi_' . date('Y-m-d') . '.xlsx"');
$writer->save('php://output');
?>
