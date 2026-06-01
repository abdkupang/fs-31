<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Data Peserta Didik';
$filter_nama = $_GET['nama'] ?? '';
$filter_jk   = $_GET['jk'] ?? 'all'; // all | L | P

$sql = "
    SELECT p.*, k.nama_kelas, k.kategori,
        (SELECT COUNT(*) FROM dokumen_peserta dp WHERE dp.id_peserta = p.id_peserta AND dp.jenis_dokumen = 'sertifikat' AND dp.status = 'aktif') as jumlah_sertifikat,
        (SELECT COUNT(*) FROM dokumen_peserta dp WHERE dp.id_peserta = p.id_peserta AND dp.jenis_dokumen = 'raport' AND dp.status = 'aktif') as jumlah_raport
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.status = ?
";

$params = ['aktif'];

// Filter nama
if (!empty($filter_nama)) {
    $sql .= " AND p.nama_lengkap LIKE ?";
    $params[] = '%' . $filter_nama . '%';
}

// Filter jenis kelamin
if ($filter_jk !== 'all') {
    $sql .= " AND p.jenis_kelamin = ?";
    $params[] = $filter_jk;
}

$sql .= " ORDER BY p.created_at DESC";

$peserta = query($sql, $params);



include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Peserta Didik</li>
        </ol>
    </nav>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Peserta Didik</h2>
        <div>
            <!-- <a href="import_excel" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Import Excel
            </a> -->
            <a href="tambah" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Peserta
            </a>
            <a href="hapus_semua" 
            class="btn btn-danger"
   onclick="return confirm(
       'Jika peserta masih aktif, data akan dinonaktifkan.\n' +
       'Jika sudah nonaktif, data akan dihapus permanen.\n\n' +
       'Lanjutkan?'
   )">                <i class="fas fa-trash-alt"></i> Hapus Semua
            </a>

        </div>
    </div>
    
    <?php showFlashMessage(); ?>
    <!-- Filter Nama & Jenis Kelamin -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">

            <div class="col-md-5">
                <label class="form-label">Cari Nama Peserta</label>
                <input type="text" name="nama" class="form-control"
                       placeholder="Masukkan nama peserta..."
                       value="<?= htmlspecialchars($filter_nama) ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Jenis Kelamin</label>
                <select name="jk" class="form-select">
                    <option value="all" <?= $filter_jk === 'all' ? 'selected' : '' ?>>Semua</option>
                    <option value="L" <?= $filter_jk === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $filter_jk === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>

            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Terapkan Filter
                </button>
            </div>

        </form>
    </div>
</div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover datatable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>Jenis Kelamin</th>

                            <th>Usia</th>
                            <th>Kelas</th>
                            <th>Skor Kemampuan</th>
                            <th>Dokumen</th>
                            <th>No HP</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($peserta as $p): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= sanitize($p['nama_lengkap']) ?></strong></td>
                                <td>
    <?= !empty($p['jenis_kelamin']) ? $p['jenis_kelamin'] : '-' ?>
</td>
                                <td><?= $p['usia'] ?? '-' ?> tahun</td>
                                <td>
                                    <?php if ($p['nama_kelas']): ?>
                                        <span class="badge bg-primary">
                                            <?= sanitize($p['nama_kelas']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Belum ada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($p['skor_kemampuan']): ?>
                                        <span class="badge bg-success">
                                            <?= formatDesimal($p['skor_kemampuan']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Belum dinilai</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-success me-1" style="cursor:pointer" onclick="lihatDokumen(<?= $p['id_peserta'] ?>, '<?= addslashes(sanitize($p['nama_lengkap'])) ?>')" title="Sertifikat">
                                        <i class="fas fa-certificate"></i> <?= $p['jumlah_sertifikat'] ?>
                                    </span>
                                    <span class="badge bg-warning text-dark" style="cursor:pointer" onclick="lihatDokumen(<?= $p['id_peserta'] ?>, '<?= addslashes(sanitize($p['nama_lengkap'])) ?>')" title="Raport">
                                        <i class="fas fa-book"></i> <?= $p['jumlah_raport'] ?>
                                    </span>
                                </td>
                                <td><?= $p['no_hp'] ?? '-' ?></td>
                                <td>
                                    <span class="badge bg-<?= $p['status'] == 'aktif' ? 'success' : 'danger' ?>">
                                        <?= ucfirst($p['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail/<?= createSlug($p['nama_lengkap'] ?: $p['id_peserta']) ?>" 
                                           class="btn btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit?id=<?= $p['id_peserta'] ?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="hapus?id=<?= $p['id_peserta'] ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirmDelete('<?= sanitize($p['nama_lengkap']) ?>')"
                                           title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Dokumen -->
<div class="modal fade" id="modalDokumen" tabindex="-1" aria-labelledby="modalDokumenLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalDokumenLabel"><i class="fas fa-file-alt"></i> Dokumen Peserta</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalDokumenBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Memuat dokumen...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function lihatDokumen(idPeserta, namaPeserta) {
    const modal = new bootstrap.Modal(document.getElementById('modalDokumen'));
    document.getElementById('modalDokumenLabel').innerHTML = '<i class="fas fa-file-alt"></i> Dokumen: ' + namaPeserta;
    document.getElementById('modalDokumenBody').innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Memuat dokumen...</p></div>';
    modal.show();

    fetch('ajax_dokumen.php?id_peserta=' + idPeserta)
        .then(r => r.json())
        .then(data => {
            let html = '';
            if (data.length === 0) {
                html = '<div class="text-center text-muted py-4"><i class="fas fa-folder-open fa-3x mb-3"></i><p>Belum ada dokumen.</p></div>';
            } else {
                // Group by jenis_dokumen
                const sertifikat = data.filter(d => d.jenis_dokumen === 'sertifikat');
                const raport = data.filter(d => d.jenis_dokumen === 'raport');

                if (sertifikat.length > 0) {
                    html += '<h6 class="mb-3"><i class="fas fa-certificate text-success"></i> Sertifikat (' + sertifikat.length + ')</h6>';
                    html += renderDokumenCards(sertifikat);
                }
                if (raport.length > 0) {
                    html += '<h6 class="mb-3 mt-4"><i class="fas fa-book text-warning"></i> Raport Penilaian (' + raport.length + ')</h6>';
                    html += renderDokumenCards(raport);
                }
            }
            document.getElementById('modalDokumenBody').innerHTML = html;
        })
        .catch(() => {
            document.getElementById('modalDokumenBody').innerHTML = '<div class="alert alert-danger">Gagal memuat dokumen.</div>';
        });
}

function renderDokumenCards(docs) {
    let html = '<div class="row g-2">';
    docs.forEach(d => {
        const isImage = ['jpg','jpeg','png'].includes(d.tipe_file);
        const icon = isImage ? 'fa-file-image text-info' : 'fa-file-pdf text-danger';
        const size = (d.ukuran_file / 1024).toFixed(1);
        html += `
        <div class="col-md-6">
            <div class="card border h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-start mb-2">
                        <i class="fas ${icon} fa-2x me-2"></i>
                        <div class="flex-grow-1 overflow-hidden">
                            <h6 class="mb-0 text-truncate">${escHtml(d.judul)}</h6>
                            <small class="text-muted">${escHtml(d.nama_file)}</small>
                        </div>
                    </div>
                    ${d.deskripsi ? '<p class="mb-1 small text-muted"><i class="fas fa-info-circle"></i> ' + escHtml(d.deskripsi) + '</p>' : ''}
                    ${d.periode ? '<small class="d-block text-muted"><i class="fas fa-calendar"></i> ' + escHtml(d.periode) + '</small>' : ''}
                    ${d.tanggal_terbit ? '<small class="d-block text-muted"><i class="fas fa-clock"></i> ' + d.tanggal_terbit + '</small>' : ''}
                    <small class="d-block text-muted"><i class="fas fa-hdd"></i> ${size} KB</small>
                </div>
                <div class="card-footer bg-transparent p-2 d-flex gap-1">
                    <a href="../../${d.path_file}" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="fas fa-eye"></i> Lihat
                    </a>
                    <a href="../../${d.path_file}" download="${escHtml(d.nama_file)}" class="btn btn-sm btn-outline-success flex-grow-1">
                        <i class="fas fa-download"></i> Unduh
                    </a>
                </div>
            </div>
        </div>`;
    });
    html += '</div>';
    return html;
}

function escHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
</script>

<?php include '../../includes/footer.php'; ?>