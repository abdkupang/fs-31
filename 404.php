<?php
$page_title = 'Halaman Tidak Ditemukan';
include 'includes/header.php';
?>
<style>
.error-page {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100vh;
    background-color: #f4f6f9;
}
.error-content {
    text-align: center;
    background: #fff;
    padding: 3rem;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}
.error-content h1 {
    font-size: 5rem;
    font-weight: bold;
    color: #dc3545;
}
.error-content h3 {
    margin-bottom: 1rem;
    color: #333;
}
</style>

<div class="error-page">
    <div class="error-content">
        <h1>404</h1>
        <h3>Oops! Halaman Tidak Ditemukan.</h3>
        <p class="text-muted mb-4">
            Maaf, halaman yang Anda cari mungkin telah dihapus, dipindahkan, atau tidak tersedia.
        </p>
        <a href="/" class="btn btn-primary">
            <i class="fas fa-home"></i> Kembali ke Beranda
        </a>
    </div>
</div>

</body>
</html>
