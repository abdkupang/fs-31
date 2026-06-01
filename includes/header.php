<?php
// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default page title jika tidak didefinisikan
if (!isset($page_title)) {
    $page_title = 'FS 31 Soccer School';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Manajemen Kelas Sepak Bola FS 31 Soccer School">
    <meta name="author" content="FS 31 Soccer School">
    <title><?= $page_title ?> | FS 31 Soccer School</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome (Icon) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS (untuk tabel dengan fitur sorting, search, pagination) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= time() ?>">
</head>
<?php
$body_class = '';
$is_backoffice = false;
$uri = $_SERVER['REQUEST_URI'];

if (isset($_SESSION['role'])) {
    $body_class = 'theme-' . $_SESSION['role'];
}

if (strpos($uri, '/admin/') !== false || strpos($uri, '/pelatih/') !== false || strpos($uri, '/wali/') !== false || strpos($_SERVER['PHP_SELF'], 'dashboard') !== false || isset($is_dashboard)) {
    $is_backoffice = true;
}
?>
<body class="<?= $is_backoffice ? 'dashboard-page' : 'sub-page' ?> <?= $body_class ?>">