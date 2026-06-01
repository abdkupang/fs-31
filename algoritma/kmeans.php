<?php
/**
 * Algoritma K-Means Clustering
 */

require_once 'helper.php';
require_once 'normalisasi.php';

/**
 * Inisialisasi centroid awal (DETERMINISTIK berdasarkan usia)
 * Untuk menghindari hasil random yang buruk
 */
function initializeCentroids($data, $k) {
    $centroids = [];
    $n = count($data);
    
    // PERBAIKAN: Gunakan centroid deterministik berdasarkan kuartil usia
    // Sort data berdasarkan usia (dimensi pertama = index 0)
    $sorted_data = $data;
    usort($sorted_data, function($a, $b) {
        return $a[0] <=> $b[0]; // Sort by usia
    });
    
    // Bagi data menjadi k bagian yang sama
    $segment_size = floor($n / $k);
    
    for ($i = 0; $i < $k; $i++) {
        // Ambil data dari tengah setiap segment
        $segment_start = $i * $segment_size;
        $segment_middle = $segment_start + floor($segment_size / 2);
        
        // Pastikan tidak melewati batas array
        if ($segment_middle >= $n) {
            $segment_middle = $n - 1;
        }
        
        $centroids[] = $sorted_data[$segment_middle];
    }
    
    return $centroids;
}

/**
 * Assign setiap data point ke cluster terdekat
 */
function assignClusters($data, $centroids) {
    $clusters = array_fill(0, count($centroids), []);
    $assignments = [];
    
    foreach ($data as $index => $point) {
        $minDistance = PHP_FLOAT_MAX;
        $closestCluster = 0;
        
        foreach ($centroids as $clusterIndex => $centroid) {
            // Euclidean Distance murni sesuai rumus di skripsi (Persamaan 1):
            // d(x,c) = sqrt(sum((xi - ci)^2))
            // Kedua variabel sudah dinormalisasi Min-Max sehingga
            // kontribusinya sudah seimbang, tidak perlu bobot tambahan
            $distance = euclideanDistance($point, $centroid);
            if ($distance < $minDistance) {
                $minDistance = $distance;
                $closestCluster = $clusterIndex;
            }
        }
        
        $clusters[$closestCluster][] = $point;
        $assignments[$index] = [
            'cluster' => $closestCluster,
            'distance' => $minDistance
        ];
    }
    
    return [
        'clusters' => $clusters,
        'assignments' => $assignments
    ];
}

/**
 * Update centroid berdasarkan rata-rata cluster
 */
function updateCentroids($clusters) {
    $centroids = [];
    
    foreach ($clusters as $cluster) {
        if (empty($cluster)) {
            // Jika cluster kosong, gunakan centroid random
            $centroids[] = [rand(0, 100) / 100, rand(0, 100) / 100];
        } else {
            $centroids[] = calculateCentroid($cluster);
        }
    }
    
    return $centroids;
}

/**
 * Cek apakah centroid sudah konvergen
 */
function hasConverged($oldCentroids, $newCentroids, $tolerance = 0.0001) {
    foreach ($oldCentroids as $i => $oldCentroid) {
        $distance = euclideanDistance($oldCentroid, $newCentroids[$i]);
        if ($distance > $tolerance) {
            return false;
        }
    }
    return true;
}

/**
 * Main K-Means Algorithm
 * 
 * @param array $data Array of data points [usia, skor]
 * @param int $k Jumlah cluster (default: 4) — U10, U13, U15, U17
 * @param int $maxIterations Maksimal iterasi (default: 100)
 * @return array Hasil clustering
 */
function kmeans($data, $k = 4, $maxIterations = 100) {
    $n = count($data);
    
    if ($n < $k) {
        throw new Exception("Jumlah data ($n) kurang dari jumlah cluster ($k)");
    }
    
    // 1. Inisialisasi centroid
    $centroids = initializeCentroids($data, $k);
    $iterations = 0;
    
    // 2. Iterasi sampai konvergen atau max iterations
    do {
        $oldCentroids = $centroids;
        
        // 3. Assign data ke cluster
        $result = assignClusters($data, $centroids);
        $clusters = $result['clusters'];
        $assignments = $result['assignments'];
        
        // 4. Update centroid
        $centroids = updateCentroids($clusters);
        
        $iterations++;
        
    } while (!hasConverged($oldCentroids, $centroids) && $iterations < $maxIterations);
    
    return [
        'centroids' => $centroids,
        'clusters' => $clusters,
        'assignments' => $assignments,
        'iterations' => $iterations
    ];
}
?>