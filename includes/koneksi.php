<?php		// koneksi.php : membuka koneksi ke MySQL (kredensial TIDAK ditulis di sini)
require_once __DIR__ . '/config.php';

// Ambil konfigurasi database dari file eksternal atau default lokal XAMPP
$konfigurasiDb = muatKonfigurasiAplikasi();
$host = $konfigurasiDb['db_host'];
$user = $konfigurasiDb['db_user'];
$password = $konfigurasiDb['db_pass'];
$database = $konfigurasiDb['db_name'];

$mysqli = null;

// Tangani kegagalan koneksi secara aman agar tidak memutus render halaman publik
if ($host !== '' && $user !== '' && $database !== '') {
	try {
		$koneksi = new mysqli($host, $user, $password, $database);
		if ($koneksi->connect_error) {
			error_log('Koneksi MySQL gagal: ' . $koneksi->connect_error);
		} else {
			$koneksi->set_charset('utf8mb4');
			$mysqli = $koneksi;
		}
	} catch (mysqli_sql_exception $exception) {
		error_log('Koneksi MySQL gagal: ' . $exception->getMessage());
	}
} else {
	error_log('Konfigurasi database tidak lengkap.');
}
