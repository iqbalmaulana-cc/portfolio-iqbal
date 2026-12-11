<?php
// Konfigurasi koneksi database lokal XAMPP
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'db_maulana';

$mysqli = new mysqli($host, $user, $password, $database);

// Hentikan halaman jika koneksi awal ke MySQL gagal
if ($mysqli->connect_error) {
	die('Koneksi MySQL gagal: ' . $mysqli->connect_error);
}

$mysqli->set_charset('utf8mb4');
