<?php
/**
 * Helper Functions untuk Algoritma K-Means
 * Fungsi-fungsi matematika dasar
 */

/**
 * Hitung jarak Euclidean antara 2 titik
 */
function euclideanDistance($point1, $point2) {
    $sum = 0;
    for ($i = 0; $i < count($point1); $i++) {
        $sum += pow($point1[$i] - $point2[$i], 2);
    }
    return sqrt($sum);
}

/**
 * Hitung rata-rata dari array
 */
function average($array) {
    if (empty($array)) return 0;
    return array_sum($array) / count($array);
}

/**
 * Cari nilai minimum dari array
 */
function findMin($array) {
    return empty($array) ? 0 : min($array);
}

/**
 * Cari nilai maksimum dari array
 */
function findMax($array) {
    return empty($array) ? 0 : max($array);
}

/**
 * Hitung centroid (rata-rata semua titik dalam cluster)
 */
function calculateCentroid($points) {
    if (empty($points)) return [0, 0];
    
    $dimensions = count($points[0]);
    $centroid = array_fill(0, $dimensions, 0);
    
    foreach ($points as $point) {
        for ($i = 0; $i < $dimensions; $i++) {
            $centroid[$i] += $point[$i];
        }
    }
    
    $count = count($points);
    for ($i = 0; $i < $dimensions; $i++) {
        $centroid[$i] /= $count;
    }
    
    return $centroid;
}

/**
 * Cari titik terdekat dari sebuah titik ke array of points
 */
function findNearestPoint($point, $points) {
    $minDistance = PHP_FLOAT_MAX;
    $nearestIndex = 0;
    
    foreach ($points as $index => $p) {
        $distance = euclideanDistance($point, $p);
        if ($distance < $minDistance) {
            $minDistance = $distance;
            $nearestIndex = $index;
        }
    }
    
    return $nearestIndex;
}
?>