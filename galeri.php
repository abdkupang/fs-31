<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri - FS 31 Soccer School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="sub-page">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="fas fa-futbol"></i>
                FS 31 SOCCER SCHOOL
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a href="index.html" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Kembali ke Beranda
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container text-center">
            <h1 class="page-title">GALERI KEGIATAN</h1>
            <p class="page-subtitle">Dokumentasi Lengkap Kegiatan & Prestasi FS 31 Soccer School</p>
        </div>
    </div>

    <!-- Filter Buttons -->
    <div class="container">
        <div class="filter-buttons">
            <button class="filter-btn active" data-filter="all">Semua</button>
            <button class="filter-btn" data-filter="latihan">Latihan</button>
            <button class="filter-btn" data-filter="turnamen">Turnamen</button>
            <button class="filter-btn" data-filter="kegiatan">Kegiatan</button>
            <button class="filter-btn" data-filter="prestasi">Prestasi</button>
        </div>

        <!-- Gallery Grid -->
        <div class="gallery-grid">
            <!-- Latihan Rutin -->
            <div class="gallery-item" data-category="latihan" data-bs-toggle="modal" data-bs-target="#modal1">
                <img src="assets/gambar/galeri-1.png" alt="Latihan Rutin">
                <div class="gallery-overlay">
                    <div class="gallery-title">Latihan Rutin</div>
                    <div class="gallery-desc">Sesi latihan teknik dasar passing dan dribbling</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>15 Maret 2024</div>
                </div>
            </div>

            <!-- Latihan Pantai -->
            <div class="gallery-item" data-category="latihan" data-bs-toggle="modal" data-bs-target="#modal2">
                <img src="assets/gambar/galeri-2.png" alt="Latihan Pantai">
                <div class="gallery-overlay">
                    <div class="gallery-title">Latihan Pantai</div>
                    <div class="gallery-desc">Latihan fisik dan stamina di pantai Losari</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>22 Maret 2024</div>
                </div>
            </div>

            <!-- Berenang -->
            <div class="gallery-item" data-category="kegiatan" data-bs-toggle="modal" data-bs-target="#modal3">
                <img src="assets/gambar/galeri-3.png" alt="Berenang">
                <div class="gallery-overlay">
                    <div class="gallery-title">Aktivitas Berenang</div>
                    <div class="gallery-desc">Berenang untuk melatih pernafasan dan kebugaran</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>5 April 2024</div>
                </div>
            </div>

            <!-- Persiapan Ujicoba -->
            <div class="gallery-item" data-category="turnamen" data-bs-toggle="modal" data-bs-target="#modal4">
                <img src="assets/gambar/galeri-4.png" alt="Ujicoba">
                <div class="gallery-overlay">
                    <div class="gallery-title">Persiapan Ujicoba</div>
                    <div class="gallery-desc">Briefing sebelum pertandingan uji coba</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>18 April 2024</div>
                </div>
            </div>

            <!-- Coaching Clinic -->
            <div class="gallery-item" data-category="kegiatan" data-bs-toggle="modal" data-bs-target="#modal5">
                <img src="assets/gambar/galeri-5.png" alt="Coaching Clinic">
                <div class="gallery-overlay">
                    <div class="gallery-title">Coaching Clinic</div>
                    <div class="gallery-desc">Pelatihan dari pelatih berlisensi UEFA</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>2 Mei 2024</div>
                </div>
            </div>

            <!-- Tournament -->
            <div class="gallery-item" data-category="turnamen" data-bs-toggle="modal" data-bs-target="#modal6">
                <img src="assets/gambar/galeri-6.png" alt="Tournament">
                <div class="gallery-overlay">
                    <div class="gallery-title">Turnamen Antar SSB</div>
                    <div class="gallery-desc">Pertandingan melawan SSB Makassar United</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>12 Mei 2024</div>
                </div>
            </div>

            <!-- Latihan Taktik -->
            <div class="gallery-item" data-category="latihan">
                <img src="assets/gambar/galeri-7.png" alt="Latihan Taktik">
                <div class="gallery-overlay">
                    <div class="gallery-title">Latihan Taktik</div>
                    <div class="gallery-desc">Latihan formasi dan strategi permainan</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>20 Mei 2024</div>
                </div>
            </div>

            <!-- Juara Tournament -->
            <div class="gallery-item" data-category="prestasi">
                <img src="assets/gambar/galeri-8.png" alt="Juara">
                <div class="gallery-overlay">
                    <div class="gallery-title">Juara 1 Karebosi Cup</div>
                    <div class="gallery-desc">Penyerahan trofi juara 1 kategori U-12</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>28 Mei 2024</div>
                </div>
            </div>

            <!-- Tour Polman -->
            <div class="gallery-item" data-category="kegiatan">
                <img src="assets/gambar/galeri-9.png" alt="Tour">
                <div class="gallery-overlay">
                    <div class="gallery-title">Tour & Ujicoba di Polman</div>
                    <div class="gallery-desc">Kunjungan dan uji coba di Kabupaten Polewali Mandar</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>8 Juni 2024</div>
                </div>
            </div>

            <!-- Latihan Fisik -->
            <div class="gallery-item" data-category="latihan">
                <img src="assets/gambar/galeri-10.png" alt="Fisik">
                <div class="gallery-overlay">
                    <div class="gallery-title">Latihan Fisik Intensif</div>
                    <div class="gallery-desc">Program peningkatan stamina dan kekuatan</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>15 Juni 2024</div>
                </div>
            </div>

            <!-- PAJL Nasional -->
            <div class="gallery-item" data-category="turnamen">
                <img src="assets/gambar/galeri-11.png" alt="PAJL">
                <div class="gallery-overlay">
                    <div class="gallery-title">PAJL Seri Nasional</div>
                    <div class="gallery-desc">Mewakili Sulsel di ajang nasional PAJL</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>25 Juni 2024</div>
                </div>
            </div>

            <!-- Team Building -->
            <div class="gallery-item" data-category="kegiatan">
                <img src="assets/gambar/galeri-12.png" alt="Team Building">
                <div class="gallery-overlay">
                    <div class="gallery-title">Team Building</div>
                    <div class="gallery-desc">Kegiatan outbound untuk membangun kekompakan tim</div>
                    <div class="gallery-date"><i class="fas fa-calendar me-1"></i>5 Juli 2024</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Example -->
    <div class="modal fade" id="modal1" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Latihan Rutin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <img src="assets/gambar/galeri-1.png" alt="Latihan Rutin" class="img-fluid rounded mb-3">
                    <p><strong>Tanggal:</strong> 15 Maret 2024</p>
                    <p><strong>Lokasi:</strong> Lapangan Karebosi, Makassar</p>
                    <p><strong>Deskripsi:</strong> Sesi latihan rutin yang fokus pada teknik dasar passing dan dribbling. Peserta didik dibagi menjadi beberapa kelompok berdasarkan usia untuk latihan yang lebih efektif.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter functionality
        const filterBtns = document.querySelectorAll('.filter-btn');
        const galleryItems = document.querySelectorAll('.gallery-item');

        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all buttons
                filterBtns.forEach(b => b.classList.remove('active'));
                // Add active class to clicked button
                btn.classList.add('active');

                const filter = btn.getAttribute('data-filter');

                galleryItems.forEach(item => {
                    if (filter === 'all' || item.getAttribute('data-category') === filter) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>