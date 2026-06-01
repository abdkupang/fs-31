<?php
// Set header untuk download CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template_import_peserta_' . date('Ymd') . '.csv"');

// Buka output stream
$output = fopen('php://output', 'w');

// Tulis UTF-8 BOM (agar Excel baca karakter Indonesia dengan benar)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header kolom
fputcsv($output, [
    'Nama Lengkap',
    'Tempat Lahir', 
    'Tanggal Lahir',
    'NISN',
    'NIK',
    'No HP',
    'Agama',
    'Alamat'
]);

// Contoh data (3 baris)
$contoh_data = [
    ['Ahmad Rifai', 'Makassar', '2015-05-10', '0051234567', '7371051005150001', '081234567890', 'Islam', 'Jl. Pettarani No. 10, Makassar'],
    ['Budi Santoso', 'Jakarta', '2012-08-22', '0051234568', '3175082208120001', '082345678901', 'Kristen', 'Jl. Sudirman No. 20, Jakarta'],
    ['Citra Dewi', 'Surabaya', '2010-03-15', '0051234569', '3578031503100001', '083456789012', 'Katolik', 'Jl. Raya Darmo No. 30, Surabaya'],
];

foreach ($contoh_data as $row) {
    fputcsv($output, $row);
}

fclose($output);
exit;
?>