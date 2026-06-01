<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Ambil ID dari URL
$id_user = $_GET['id'] ?? 0;

// Cek apakah user ada
$user = query("SELECT * FROM user WHERE id_user = ?", [$id_user]);

if (empty($user)) {
    redirect('lihat', 'Data user tidak ditemukan!', 'danger');
}

$user = $user[0];
$nama_user = $user['nama'];

// TIDAK BOLEH HAPUS ADMIN
if ($user['role'] == 'admin') {
    redirect('lihat', 'Tidak dapat menghapus akun administrator!', 'danger');
}

// CEK APAKAH WALI PUNYA ANAK DIDIK
if ($user['role'] == 'wali') {
    $cek_anak = query("SELECT COUNT(*) as total FROM peserta_didik WHERE id_wali = ?", [$id_user]);
    $jumlah_anak = $cek_anak[0]['total'];
    
    if ($jumlah_anak > 0) {
        redirect('lihat', 
                 "Tidak dapat menghapus wali '$nama_user' karena masih memiliki $jumlah_anak anak didik yang terdaftar. Hapus atau pindahkan anak didik terlebih dahulu!", 
                 'danger');
    }
}

// CEK APAKAH PELATIH SUDAH MEMBUAT PENILAIAN
if ($user['role'] == 'pelatih') {
    $cek_penilaian = query("SELECT COUNT(*) as total FROM penilaian_kemampuan WHERE id_pelatih = ?", [$id_user]);
    $jumlah_penilaian = $cek_penilaian[0]['total'];
    
    if ($jumlah_penilaian > 0) {
        redirect('lihat', 
                 "Tidak dapat menghapus pelatih '$nama_user' karena sudah membuat $jumlah_penilaian penilaian. Data penilaian akan hilang jika pelatih dihapus!", 
                 'danger');
    }
}

// Proses hapus (HARD DELETE)
$sql = "DELETE FROM user WHERE id_user = ?";

if (execute($sql, [$id_user])) {
    redirect('lihat', "Akun '$nama_user' berhasil dihapus!", 'success');
} else {
    redirect('lihat', 'Gagal menghapus akun user!', 'danger');
}
?>