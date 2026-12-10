<?php
// Konfigurasi koneksi database lokal XAMPP
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'db_maulana';

$mysqli = new mysqli($host, $user, $password);

if ($mysqli->connect_error) {
	die('Koneksi MySQL gagal: ' . $mysqli->connect_error);
}

if (!$mysqli->set_charset('utf8mb4')) {
	die('Pengaturan karakter MySQL gagal: ' . $mysqli->error);
}

if (!$mysqli->query("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
	die('Pembuatan database gagal: ' . $mysqli->error);
}

if (!$mysqli->select_db($database)) {
	die('Pemilihan database gagal: ' . $mysqli->error);
}

function galleryTableExists($mysqli, $tableName)
{
	$result = $mysqli->query("SHOW TABLES LIKE '" . $mysqli->real_escape_string($tableName) . "'");
	if (!$result) {
		die('Pemeriksaan tabel galeri gagal: ' . $mysqli->error);
	}

	return $result->num_rows > 0;
}

function galleryCreateTable($mysqli)
{
	$sql = "
		CREATE TABLE IF NOT EXISTS gallery (
			id INT UNSIGNED NOT NULL AUTO_INCREMENT,
			file_path VARCHAR(150) NOT NULL,
			kategori ENUM('design','photography') NOT NULL,
			orientasi ENUM('portrait','landscape') NOT NULL,
			sumber_edit ENUM('original','ai') NOT NULL,
			PRIMARY KEY (id)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
	";

	if (!$mysqli->query($sql)) {
		die('Pembuatan tabel gallery gagal: ' . $mysqli->error);
	}
}

function galleryGetLegacyFile($storedPath, $projectRoot)
{
	$normalizedPath = str_replace('\\', '/', $storedPath);
	if ($normalizedPath === '' || preg_match('#^[a-z][a-z0-9+.-]*://#i', $normalizedPath) || preg_match('#(^|/)\.\.?(/|$)#', $normalizedPath)) {
		return false;
	}

	$relativePath = ltrim($normalizedPath, '/');
	$localPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
	$realPath = realpath($localPath);
	$realRoot = realpath($projectRoot);
	if ($realPath === false || $realRoot === false) {
		return false;
	}

	$rootPrefix = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
	if (strncasecmp($realPath, $rootPrefix, strlen($rootPrefix)) !== 0 || !is_file($realPath)) {
		return false;
	}

	return $realPath;
}

function galleryMigrateLegacyRows($mysqli, $projectRoot)
{
	$result = $mysqli->query('SELECT * FROM galeri ORDER BY id ASC');
	if (!$result) {
		die('Pembacaan data galeri lama gagal: ' . $mysqli->error);
	}

	$rows = [];
	while ($row = $result->fetch_assoc()) {
		$oldPath = isset($row['file_path'])
			? $row['file_path']
			: (isset($row['nama_file']) ? $row['nama_file'] : (isset($row['nama_pengirim']) ? $row['nama_pengirim'] : ''));
		$pathParts = explode('/', str_replace('\\', '/', $oldPath));
		$kategori = '';
		foreach ($pathParts as $pathPart) {
			if ($pathPart === 'design' || $pathPart === 'desain') {
				$kategori = 'design';
				break;
			}
			if ($pathPart === 'photography') {
				$kategori = 'photography';
				break;
			}
		}
		$kategoriLama = isset($row['kategori']) ? $row['kategori'] : '';
		if ($kategori === '' && in_array($kategoriLama, ['design', 'photography'], true)) {
			$kategori = $kategoriLama;
		}

		if ($kategori === '') {
			die('Migrasi galeri dihentikan: kategori record ID ' . (int) $row['id'] . ' tidak dapat ditentukan dari path gambar.');
		}

		$sourceFile = galleryGetLegacyFile($oldPath, $projectRoot);
		$imageInfo = $sourceFile !== false ? @getimagesize($sourceFile) : false;
		if ($imageInfo === false || $imageInfo[0] === $imageInfo[1]) {
			die('Migrasi galeri dihentikan: orientasi gambar record ID ' . (int) $row['id'] . ' tidak dapat ditentukan dari file.');
		}

		$orientasi = $imageInfo[0] > $imageInfo[1] ? 'landscape' : 'portrait';
		$sumberEdit = isset($row['sumber_edit']) ? $row['sumber_edit'] : '';
		if ($sumberEdit === 'manual') {
			$sumberEdit = 'original';
		}
		if (!in_array($sumberEdit, ['original', 'ai'], true)) {
			die('Migrasi galeri dihentikan: sumber_edit record ID ' . (int) $row['id'] . ' tidak dapat dipetakan.');
		}

		$mimeExtensions = [
			'image/jpeg' => 'jpg',
			'image/png' => 'png',
			'image/gif' => 'gif',
			'image/webp' => 'webp',
		];
		$mime = isset($imageInfo['mime']) ? $imageInfo['mime'] : '';
		$extension = isset($mimeExtensions[$mime]) ? $mimeExtensions[$mime] : '';
		if ($extension === '') {
			die('Migrasi galeri dihentikan: format gambar record ID ' . (int) $row['id'] . ' tidak didukung.');
		}

		$baseName = pathinfo($oldPath, PATHINFO_FILENAME);
		$baseName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $baseName);
		$baseName = trim(substr((string) $baseName, 0, 70), '-_');
		if ($baseName === '') {
			$baseName = 'gambar';
		}

		$fileName = 'legacy-' . (int) $row['id'] . '-' . $baseName . '.' . $extension;
		$rows[] = [
			'id' => (int) $row['id'],
			'source_file' => $sourceFile,
			'destination_file' => $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'gallery' . DIRECTORY_SEPARATOR . $fileName,
			'file_path' => 'assets/gallery/' . $fileName,
			'kategori' => $kategori,
			'orientasi' => $orientasi,
			'sumber_edit' => $sumberEdit,
		];
	}

	$galleryDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'gallery';
	if (!is_dir($galleryDirectory) && !mkdir($galleryDirectory, 0755, true) && !is_dir($galleryDirectory)) {
		die('Migrasi galeri gagal: folder assets/gallery tidak dapat dibuat.');
	}

	$copiedFiles = [];
	foreach ($rows as $row) {
		if (file_exists($row['destination_file'])) {
			$sourceHash = hash_file('sha256', $row['source_file']);
			$destinationHash = hash_file('sha256', $row['destination_file']);
			if ($sourceHash === false || $sourceHash !== $destinationHash) {
				foreach ($copiedFiles as $copiedFile) {
					if (!unlink($copiedFile)) {
						error_log('Pembersihan file migrasi galeri gagal: ' . $copiedFile);
					}
				}
				die('Migrasi galeri dihentikan: nama file tujuan sudah digunakan: ' . $row['file_path']);
			}
		} elseif (!copy($row['source_file'], $row['destination_file'])) {
			foreach ($copiedFiles as $copiedFile) {
				if (!unlink($copiedFile)) {
					error_log('Pembersihan file migrasi galeri gagal: ' . $copiedFile);
				}
			}
			die('Migrasi galeri gagal menyalin gambar record ID ' . $row['id'] . '.');
		} else {
			$copiedFiles[] = $row['destination_file'];
		}
	}

	$transactionStarted = false;
	$stmt = null;
	try {
		if (!$mysqli->begin_transaction()) {
			throw new mysqli_sql_exception($mysqli->error);
		}
		$transactionStarted = true;

		$stmt = $mysqli->prepare('INSERT INTO gallery (id, file_path, kategori, orientasi, sumber_edit) VALUES (?, ?, ?, ?, ?)');
		if (!$stmt) {
			throw new mysqli_sql_exception($mysqli->error);
		}

		foreach ($rows as $row) {
			$id = $row['id'];
			$filePath = $row['file_path'];
			$kategori = $row['kategori'];
			$orientasi = $row['orientasi'];
			$sumberEdit = $row['sumber_edit'];
			$stmt->bind_param('issss', $id, $filePath, $kategori, $orientasi, $sumberEdit);
			if (!$stmt->execute()) {
				throw new mysqli_sql_exception($stmt->error);
			}
		}
		$stmt->close();
		$stmt = null;

		if (!$mysqli->commit()) {
			throw new mysqli_sql_exception($mysqli->error);
		}
		$transactionStarted = false;
	} catch (mysqli_sql_exception $exception) {
		if ($stmt instanceof mysqli_stmt) {
			$stmt->close();
		}
		if ($transactionStarted) {
			$mysqli->rollback();
		}
		foreach ($copiedFiles as $copiedFile) {
			if (!unlink($copiedFile)) {
				error_log('Pembersihan file migrasi galeri gagal: ' . $copiedFile);
			}
		}
		die('Migrasi data galeri gagal: ' . $exception->getMessage());
	}

	if (!$mysqli->query('DROP TABLE galeri')) {
		die('Data berhasil disalin, tetapi tabel lama galeri gagal dihapus: ' . $mysqli->error);
	}
}

$adaGallery = galleryTableExists($mysqli, 'gallery');
$adaGaleriLama = galleryTableExists($mysqli, 'galeri');

if (!$adaGallery) {
	galleryCreateTable($mysqli);
}

if ($adaGaleriLama) {
	$jumlahGallery = $mysqli->query('SELECT COUNT(*) AS jumlah FROM gallery');
	if (!$jumlahGallery) {
		die('Pemeriksaan data gallery gagal: ' . $mysqli->error);
	}
	$jumlahGallery = (int) $jumlahGallery->fetch_assoc()['jumlah'];
	if ($jumlahGallery > 0) {
		die('Migrasi galeri dihentikan: tabel gallery sudah berisi data sementara tabel galeri lama masih ada.');
	}

	galleryMigrateLegacyRows($mysqli, dirname(__DIR__));
}

$kolomGallery = $mysqli->query('SHOW COLUMNS FROM gallery');
if (!$kolomGallery) {
	die('Pemeriksaan struktur tabel gallery gagal: ' . $mysqli->error);
}

$daftarKolom = [];
while ($kolom = $kolomGallery->fetch_assoc()) {
	$daftarKolom[$kolom['Field']] = [
		'type' => strtolower($kolom['Type']),
		'null' => $kolom['Null'],
		'key' => $kolom['Key'],
		'extra' => strtolower($kolom['Extra']),
	];
}

$kolomDiharapkan = [
	'file_path' => 'varchar(150)',
	'kategori' => "enum('design','photography')",
	'orientasi' => "enum('portrait','landscape')",
	'sumber_edit' => "enum('original','ai')",
];
foreach ($kolomDiharapkan as $namaKolom => $tipeKolom) {
	if (!isset($daftarKolom[$namaKolom])
		|| $daftarKolom[$namaKolom]['type'] !== $tipeKolom
		|| $daftarKolom[$namaKolom]['null'] !== 'NO') {
		die('Struktur tabel gallery tidak sesuai skema yang diperlukan pada kolom ' . $namaKolom . '.');
	}
}

$idSesuai = isset($daftarKolom['id'])
	&& preg_match('/^int(?:\\(10\\))? unsigned$/', $daftarKolom['id']['type'])
	&& $daftarKolom['id']['null'] === 'NO'
	&& $daftarKolom['id']['key'] === 'PRI'
	&& $daftarKolom['id']['extra'] === 'auto_increment';
if (!$idSesuai) {
	die('Struktur tabel gallery tidak sesuai skema yang diperlukan pada kolom id.');
}
