<?php
require __DIR__ . '/../config/database.php';

global $conn;
try {
    $sql = file_get_contents(__DIR__ . '/add_sub_scores.sql');
    $conn->exec($sql);
    echo "Migration OK: Sub-score columns added successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist, skipping migration.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
