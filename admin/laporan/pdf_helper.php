<?php
/**
 * PDF Helper for Report Generation
 * CATATAN: Semua laporan di folder ini menggunakan mPDF
 * File ini adalah backup untuk referensi saja
 */

require_once '../../vendor/autoload.php';
use Mpdf\Mpdf;

// Helper function jika diperlukan di masa depan
function generatePDFReport($filename, $html) {
    try {
        $mpdf = new Mpdf(['tempDir' => sys_get_temp_dir()]);
        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, 'D');
    } catch (Exception $e) {
        die('PDF Error: ' . $e->getMessage());
    }
}
?>
