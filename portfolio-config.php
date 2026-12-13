<?php
// Contoh file konfigurasi aplikasi.
// Salin file ini ke LUAR public_html dengan nama config.php (atau portfolio-config.php)
// lalu isi sesuai kredensial server Anda. Jangan simpan kredensial asli di repositori.

return [
	// Pengaturan koneksi database MySQL
	'db_host' => 'localhost',				// server MySQL berada di komputer yang sama dengan PHP
	'db_user' => 'USER_DATABASE_ANDA',
	'db_pass' => 'PASSWORD_DATABASE_ANDA',
	'db_name' => 'NAMA_DATABASE_ANDA',

	// Kredensial login admin (buat hash password menggunakan password_hash di PHP)
	'admin_username' => 'admin@example.com',
	'admin_password_hash' => '$2y$10$CONTOH_HASH_PASSWORD_DARI_PASSWORD_HASH',
];
