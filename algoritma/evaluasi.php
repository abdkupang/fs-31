<?php
/**
 * Evaluasi Hasil Clustering
 * Silhouette Score & Davies-Bouldin Index
 */

require_once 'helper.php';

/**
 * Hitung Silhouette Score untuk satu data point
 */
function calculateSilhouette($point, $pointCluster, $clusters, $clusterIndex) {
    // a(i) = rata-rata jarak ke semua titik dalam cluster yang sama
    $a = 0;
    $clusterPoints = $clusters[$clusterIndex];
    
    if (count($clusterPoints) <= 1) {
        return 0; // Jika cluster hanya punya 1 titik
    }
    
    foreach ($clusterPoints as $otherPoint) {
        $a += euclideanDistance($point, $otherPoint);
    }
    $a /= (count($clusterPoints) - 1); // Exclude point itself
    
    // b(i) = rata-rata jarak minimum ke cluster terdekat
    $b = PHP_FLOAT_MAX;
    
    foreach ($clusters as $i => $cluster) {
        if ($i == $clusterIndex || empty($cluster)) continue;
        
        $avgDist = 0;
        foreach ($cluster as $otherPoint) {
            $avgDist += euclideanDistance($point, $otherPoint);
        }
        $avgDist /= count($cluster);
        
        if ($avgDist < $b) {
            $b = $avgDist;
        }
    }
    
    // s(i) = (b - a) / max(a, b)
    return ($b - $a) / max($a, $b);
}

/**
 * Hitung Silhouette Score untuk seluruh dataset
 */
function silhouetteScore($data, $assignments, $clusters) {
    $scores = [];
    
    foreach ($data as $index => $point) {
        $clusterIndex = $assignments[$index]['cluster'];
        $score = calculateSilhouette($point, $point, $clusters, $clusterIndex);
        $scores[] = $score;
    }
    
    return average($scores);
}

/**
 * Hitung Davies-Bouldin Index
 */
function daviesBouldinIndex($clusters, $centroids) {
    $k = count($clusters);
    $db = 0;
    
    for ($i = 0; $i < $k; $i++) {
        if (empty($clusters[$i])) continue;
        
        // S_i = rata-rata jarak titik ke centroid dalam cluster i
        $s_i = 0;
        foreach ($clusters[$i] as $point) {
            $s_i += euclideanDistance($point, $centroids[$i]);
        }
        $s_i /= count($clusters[$i]);
        
        $maxRatio = 0;
        
        for ($j = 0; $j < $k; $j++) {
            if ($i == $j || empty($clusters[$j])) continue;
            
            // S_j = rata-rata jarak titik ke centroid dalam cluster j
            $s_j = 0;
            foreach ($clusters[$j] as $point) {
                $s_j += euclideanDistance($point, $centroids[$j]);
            }
            $s_j /= count($clusters[$j]);
            
            // d_ij = jarak antar centroid
            $d_ij = euclideanDistance($centroids[$i], $centroids[$j]);
            
            if ($d_ij > 0) {
                $ratio = ($s_i + $s_j) / $d_ij;
                if ($ratio > $maxRatio) {
                    $maxRatio = $ratio;
                }
            }
        }
        
        $db += $maxRatio;
    }
    
    return $db / $k;
}

/**
 * Evaluasi lengkap hasil clustering
 */
function evaluateClustering($data, $assignments, $clusters, $centroids) {
    $silhouette = silhouetteScore($data, $assignments, $clusters);
    $daviesBouldin = daviesBouldinIndex($clusters, $centroids);
    
    return [
        'silhouette_score' => round($silhouette, 4),
        'davies_bouldin_index' => round($daviesBouldin, 4),
        'silhouette_status' => $silhouette >= 0.5 ? 'BAIK' : 'KURANG BAIK',
        'davies_bouldin_status' => $daviesBouldin < 1.0 ? 'OPTIMAL' : 'KURANG OPTIMAL'
    ];
}
?>