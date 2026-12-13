<?php		// config.php : membaca kredensial dari file di luar folder proyek
// Memuat konfigurasi database dan kredensial admin dari satu file di luar public_html
function muatKonfigurasiAplikasi()
{
	static $konfigurasi = null;
	if ($konfigurasi !== null) {
		return $konfigurasi;
	}

	// Cari file konfigurasi di direktori induk (di luar public_html atau folder proyek)
	$direktoriLuar = dirname(__DIR__, 2);
	$kandidatFile = [
		$direktoriLuar . DIRECTORY_SEPARATOR . 'portfolio-config.php',
		$direktoriLuar . DIRECTORY_SEPARATOR . 'config.php',
	];

	$dataFile = [];
	foreach ($kandidatFile as $pathFile) {
		if (@is_file($pathFile) && @is_readable($pathFile)) {
			$hasilMuat = require $pathFile;
			if (is_array($hasilMuat)) {
				$dataFile = $hasilMuat;
				break;
			}
		}
	}

	// Jika file konfigurasi eksternal belum dibuat, pakai default lokal XAMPP untuk database
	$pakaiDefaultLokal = empty($dataFile);

	$ambilNilai = static function ($kunciConfig, $namaEnv, $default = '') use ($dataFile) {
		if (isset($dataFile[$kunciConfig]) && is_string($dataFile[$kunciConfig]) && $dataFile[$kunciConfig] !== '') {
			return $dataFile[$kunciConfig];
		}

		$nilaiEnv = getenv($namaEnv);
		if (is_string($nilaiEnv) && $nilaiEnv !== '') {
			return $nilaiEnv;
		}

		return $default;
	};

	$passwordDb = '';
	if (isset($dataFile['db_pass']) && is_string($dataFile['db_pass'])) {
		$passwordDb = $dataFile['db_pass'];
	} else {
		$passwordEnv = getenv('DB_PASS');
		if (is_string($passwordEnv)) {
			$passwordDb = $passwordEnv;
		}
	}

	$konfigurasi = [
		'db_host' => $ambilNilai('db_host', 'DB_HOST', $pakaiDefaultLokal ? 'localhost' : ''),
		'db_user' => $ambilNilai('db_user', 'DB_USER', $pakaiDefaultLokal ? 'root' : ''),
		'db_pass' => $passwordDb,
		'db_name' => $ambilNilai('db_name', 'DB_NAME', $pakaiDefaultLokal ? 'db_portfolio' : ''),
		'admin_username' => $ambilNilai('admin_username', 'ADMIN_USERNAME', ''),
		'admin_password_hash' => $ambilNilai('admin_password_hash', 'ADMIN_PASSWORD_HASH', ''),
	];

	return $konfigurasi;
}
