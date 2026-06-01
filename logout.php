<?php
session_start();
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Hapus session
destroyUserSession();

// Redirect ke landing page dengan pesan
redirect('/landing-page', 'Anda berhasil logout. Silakan login kembali untuk mengakses sistem.', 'success');
?>