<?php
/**
 * Normalisasi Data menggunakan Min-Max Normalization
 */

require_once 'helper.php';

/**
 * Normalisasi satu nilai ke rentang 0-1
 */
function normalize($value, $min, $max) {
    if ($max == $min) return 0;
    return ($value - $min) / ($max - $min);
}

/**
 * Normalisasi seluruh dataset
 * Input: array of [usia, skor_kemampuan]
 * Output: array of [usia_normalized, skor_normalized]
 */
function normalizeDataset($data) {
    if (empty($data)) return [];
    
    // Nilai min-max TETAP sesuai spesifikasi penelitian (Rumus 3)
    // Untuk variabel usia: x_min = 7, x_max = 18
    // Untuk variabel kemampuan: x_min = 1, x_max = 100
    $usia_min = 7;
    $usia_max = 18;
    $skor_min = 1;
    $skor_max = 100;
    
    // Normalisasi setiap data point ke rentang 0-1
    // x' = (x - x_min) / (x_max - x_min)
    $normalized = [];
    foreach ($data as $point) {
        $normalized[] = [
            normalize($point[0], $usia_min, $usia_max), // Usia normalized
            normalize($point[1], $skor_min, $skor_max)  // Skor normalized
        ];
    }
    
    return [
        'data' => $normalized,
        'usia_min' => $usia_min,
        'usia_max' => $usia_max,
        'skor_min' => $skor_min,
        'skor_max' => $skor_max
    ];
}

/**
 * Denormalisasi (kembalikan ke nilai asli)
 */
function denormalize($normalized_value, $min, $max) {
    return ($normalized_value * ($max - $min)) + $min;
}
?>