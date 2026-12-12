<?php
require_once __DIR__ . '/../includes/admin_auth.php';
mulaiSesiAdmin();
wajibLoginAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validasiTokenCsrfAdmin($_POST['csrf_token'] ?? null)) {
	http_response_code(403);
	exit('Token CSRF tidak valid.');
}
$tokenLogout = tokenCsrfAdmin();
ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/x-icon" href="assets/favicon/favicon.ico">
	<link rel="icon" type="image/png" sizes="16x16" href="assets/favicon/favicon-16x16.png">
	<link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
	<link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png">
	<link rel="manifest" href="assets/favicon/site.webmanifest">
	<title>Dashboard Admin | Portfolio Iqbal</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Libertinus+Sans:ital,wght@0,400;0,700;1,400&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-body">
<?php
require_once __DIR__ . '/../includes/koneksi.php';

// Hentikan dashboard dengan pesan aman jika koneksi database tidak tersedia
if (!($mysqli instanceof mysqli)) {
	if (ob_get_level() > 0) {
		ob_end_clean();
	}
	http_response_code(500);
	exit('Koneksi database gagal. Periksa konfigurasi server.');
}

function hapusFileGaleri($filePath)
{
	if (!is_string($filePath)) {
		error_log('Path file galeri tidak valid saat penghapusan.');
		return false;
	}

	if (preg_match('~^assets/gallery/(?:design|photography)/[^/\\\\]+$~D', $filePath)) {
		$awalanPath = 'assets/gallery/';
		$lokasiDirektoriGaleri = __DIR__ . '/../assets/gallery';
	} elseif (preg_match('~^gallery/(?:design|photography|desain)/[^/\\\\]+$~D', $filePath)) {
		$awalanPath = 'gallery/';
		$lokasiDirektoriGaleri = __DIR__ . '/../gallery';
	} else {
		error_log('Path file galeri tidak valid saat penghapusan.');
		return false;
	}

	if (!is_dir($lokasiDirektoriGaleri)) {
		return true;
	}

	$direktoriAkar = realpath($lokasiDirektoriGaleri);
	if ($direktoriAkar === false) {
		error_log('Direktori galeri tidak ditemukan saat menghapus file.');
		return false;
	}

	$pathFile = $direktoriAkar . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($filePath, strlen($awalanPath)));
	if (!file_exists($pathFile) && !is_link($pathFile)) {
		return true;
	}

	$pathFileNyata = realpath($pathFile);
	if ($pathFileNyata === false || strpos($pathFileNyata, $direktoriAkar . DIRECTORY_SEPARATOR) !== 0 || !is_file($pathFileNyata)) {
		error_log('File galeri berada di luar direktori yang diizinkan atau bukan file biasa.');
		return false;
	}

	if (!unlink($pathFileNyata)) {
		error_log('Penghapusan file galeri gagal: ' . $pathFileNyata);
		return false;
	}

	return true;
}

// Pesan hasil operasi CRUD
$pesan = '';
$jenisPesan = '';

// Ambil data untuk mode ubah
$editData = null;
if (isset($_GET['ubah'])) {
	$idUbah = (int) $_GET['ubah'];
	$stmt = $mysqli->prepare('SELECT id, file_path, kategori, orientasi, sumber_edit FROM gallery WHERE id = ?');
	$stmt->bind_param('i', $idUbah);
	$stmt->execute();
	$result = $stmt->get_result();
	$editData = $result->fetch_assoc();
	$stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $editData === null && isset($_POST['id']) && is_scalar($_POST['id']) && (int) $_POST['id'] > 0) {
	$idForm = (int) $_POST['id'];
	$stmt = $mysqli->prepare('SELECT id, file_path, kategori, orientasi, sumber_edit FROM gallery WHERE id = ?');
	$stmt->bind_param('i', $idForm);
	$stmt->execute();
	$result = $stmt->get_result();
	$editData = $result->fetch_assoc();
	$stmt->close();
}

// Tambah atau ubah data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['hapus'])) {
	$kategori = isset($_POST['kategori']) && is_string($_POST['kategori']) ? trim($_POST['kategori']) : '';
	$orientasi = isset($_POST['orientasi']) && is_string($_POST['orientasi']) ? trim($_POST['orientasi']) : '';
	$sumberEdit = isset($_POST['sumber_edit']) && is_string($_POST['sumber_edit']) ? trim($_POST['sumber_edit']) : '';
	$id = isset($_POST['id']) && is_scalar($_POST['id']) ? (int) $_POST['id'] : 0;
	$namaFile = '';
	$fileTersimpan = '';

	if (!in_array($kategori, ['design', 'photography'], true)
		|| !in_array($orientasi, ['portrait', 'landscape'], true)
		|| !in_array($sumberEdit, ['original', 'ai'], true)) {
		$pesan = 'Pilih kategori, orientasi, dan sumber edit yang valid.';
		$jenisPesan = 'error';
	} else {
		$gambarLama = null;

		if ($id > 0) {
			$stmt = null;
			$gagalMemeriksaGambar = false;
			try {
				$stmt = $mysqli->prepare('SELECT file_path FROM gallery WHERE id = ?');
				if ($stmt) {
					$stmt->bind_param('i', $id);
					if ($stmt->execute()) {
						$result = $stmt->get_result();
						$dataLama = $result->fetch_assoc();
						$gambarLama = $dataLama['file_path'] ?? null;
					} else {
						$gagalMemeriksaGambar = true;
						error_log('Pemeriksaan gambar galeri gagal: ' . $stmt->error);
					}
				} else {
					$gagalMemeriksaGambar = true;
					error_log('Pemeriksaan gambar galeri gagal: ' . $mysqli->error);
				}
			} catch (mysqli_sql_exception $exception) {
				$gagalMemeriksaGambar = true;
				error_log('Pemeriksaan gambar galeri gagal: ' . $exception->getMessage());
			}
			if ($stmt instanceof mysqli_stmt) {
				$stmt->close();
			}

			if ($gagalMemeriksaGambar) {
				$pesan = 'Data galeri gagal diperiksa. Silakan coba lagi.';
				$jenisPesan = 'error';
			} elseif ($gambarLama === null) {
				$pesan = 'Data galeri yang akan diubah tidak ditemukan.';
				$jenisPesan = 'error';
			}
		}

		$unggahan = $_FILES['unggah_file'] ?? null;
		$errorUnggah = is_array($unggahan) && isset($unggahan['error']) && is_int($unggahan['error'])
			? $unggahan['error']
			: -1;

		if ($jenisPesan === '' && $errorUnggah === UPLOAD_ERR_NO_FILE) {
			if ($id > 0) {
				$namaFile = $gambarLama;
			} else {
				$pesan = 'Pilih file gambar yang akan ditambahkan.';
				$jenisPesan = 'error';
			}
		} elseif ($jenisPesan === '' && $errorUnggah !== UPLOAD_ERR_OK) {
			switch ($errorUnggah) {
				case UPLOAD_ERR_INI_SIZE:
				case UPLOAD_ERR_FORM_SIZE:
					$pesan = 'Ukuran file melebihi batas unggahan server.';
					break;
				case UPLOAD_ERR_PARTIAL:
					$pesan = 'File hanya terunggah sebagian. Silakan coba lagi.';
					break;
				default:
					$pesan = 'File gagal diunggah. Silakan coba lagi.';
			}
			$jenisPesan = 'error';
		} elseif ($jenisPesan === '' && $errorUnggah === UPLOAD_ERR_OK) {
			$batasUkuran = 5 * 1024 * 1024;
			$ukuranFile = isset($unggahan['size']) && is_int($unggahan['size']) ? $unggahan['size'] : 0;
			$lokasiSementara = isset($unggahan['tmp_name']) && is_string($unggahan['tmp_name'])
				? $unggahan['tmp_name']
				: '';

			if ($ukuranFile > $batasUkuran) {
				$pesan = 'Ukuran gambar maksimal 5 MB.';
				$jenisPesan = 'error';
			} elseif ($lokasiSementara === '' || !is_uploaded_file($lokasiSementara)) {
				$pesan = 'File unggahan tidak valid.';
				$jenisPesan = 'error';
			} else {
				$tipeGambar = (new finfo(FILEINFO_MIME_TYPE))->file($lokasiSementara);
				$detailGambar = @getimagesize($lokasiSementara);
				$ekstensiGambar = [
					'image/jpeg' => 'jpg',
					'image/png' => 'png',
					'image/gif' => 'gif',
					'image/webp' => 'webp',
				];

				if (!is_string($tipeGambar) || !isset($ekstensiGambar[$tipeGambar]) || $detailGambar === false) {
					$pesan = 'Format gambar harus JPEG, PNG, GIF, atau WebP.';
					$jenisPesan = 'error';
				} else {
					$namaUnggahan = isset($unggahan['name']) && is_string($unggahan['name']) ? $unggahan['name'] : '';
					$namaDasar = pathinfo($namaUnggahan, PATHINFO_FILENAME);
					$namaAman = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $namaDasar);
					$namaAman = trim(substr((string) $namaAman, 0, 80), '-_');
					if ($namaAman === '') {
						$namaAman = 'gambar';
					}

					$direktoriGaleri = __DIR__ . '/../assets/gallery/' . $kategori;
					if (!is_dir($direktoriGaleri) && !mkdir($direktoriGaleri, 0755, true) && !is_dir($direktoriGaleri)) {
						$pesan = 'Folder tujuan gambar tidak dapat dibuat.';
						$jenisPesan = 'error';
					} else {
						$namaFileAman = $namaAman . '-' . bin2hex(random_bytes(8)) . '.' . $ekstensiGambar[$tipeGambar];
						$tujuanFile = $direktoriGaleri . DIRECTORY_SEPARATOR . $namaFileAman;

						if (file_exists($tujuanFile)) {
							$pesan = 'Nama file gambar bentrok. Silakan unggah kembali.';
							$jenisPesan = 'error';
						} elseif (!move_uploaded_file($lokasiSementara, $tujuanFile)) {
							$pesan = 'Gambar gagal disimpan ke folder galeri.';
							$jenisPesan = 'error';
						} else {
							$fileTersimpan = $tujuanFile;
							$namaFile = 'assets/gallery/' . $kategori . '/' . $namaFileAman;
						}
					}
				}
			}
		}

		if ($jenisPesan === '') {
			$stmt = null;
			$berhasilSimpan = false;
			try {
				if ($id > 0) {
					$stmt = $mysqli->prepare('UPDATE gallery SET file_path = ?, kategori = ?, orientasi = ?, sumber_edit = ? WHERE id = ?');
					if ($stmt) {
						$stmt->bind_param('ssssi', $namaFile, $kategori, $orientasi, $sumberEdit, $id);
					}
				} else {
					$stmt = $mysqli->prepare('INSERT INTO gallery (file_path, kategori, orientasi, sumber_edit) VALUES (?, ?, ?, ?)');
					if ($stmt) {
						$stmt->bind_param('ssss', $namaFile, $kategori, $orientasi, $sumberEdit);
					}
				}

				if ($stmt) {
					$berhasilSimpan = $stmt->execute();
				}
			} catch (mysqli_sql_exception $exception) {
				error_log('Penyimpanan data galeri gagal: ' . $exception->getMessage());
			}

			if ($berhasilSimpan) {
				if ($id > 0 && $fileTersimpan !== '' && !hapusFileGaleri($gambarLama)) {
					$pesan = 'Data berhasil diperbarui, tetapi file gambar lama gagal dihapus.';
					$jenisPesan = 'error';
				} else {
					$pesan = $id > 0 ? 'Data berhasil diperbarui.' : 'Data berhasil ditambahkan.';
					$jenisPesan = 'success';
				}
			} else {
				if (!$stmt) {
					error_log('Penyimpanan data galeri gagal: ' . $mysqli->error);
				} elseif ($stmt->errno !== 0) {
					error_log('Penyimpanan data galeri gagal: ' . $stmt->error);
				}
				$pesan = $id > 0 ? 'Data gagal diperbarui.' : 'Data gagal ditambahkan.';
				$jenisPesan = 'error';
				if ($fileTersimpan !== '' && !unlink($fileTersimpan)) {
					error_log('Pembersihan file galeri setelah kegagalan database gagal: ' . $fileTersimpan);
				}
			}

			if ($stmt instanceof mysqli_stmt) {
				$stmt->close();
			}

			header('Location: dashboard.php?pesan=' . urlencode($pesan) . '&jenis=' . urlencode($jenisPesan));
			exit;
		}
	}
}

// Hapus data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
	$idHapus = is_scalar($_POST['hapus']) ? (int) $_POST['hapus'] : 0;
	$gambarLama = null;
	$berhasilMemeriksa = false;
	try {
		$stmt = $mysqli->prepare('SELECT file_path FROM gallery WHERE id = ?');
		if ($stmt) {
			$stmt->bind_param('i', $idHapus);
			$berhasilMemeriksa = $stmt->execute();
			if ($berhasilMemeriksa) {
				$result = $stmt->get_result();
				$dataLama = $result->fetch_assoc();
				$gambarLama = $dataLama['file_path'] ?? null;
			} else {
				error_log('Pemeriksaan data galeri untuk penghapusan gagal: ' . $stmt->error);
			}
			$stmt->close();
		} else {
			error_log('Pemeriksaan data galeri untuk penghapusan gagal: ' . $mysqli->error);
		}
	} catch (mysqli_sql_exception $exception) {
		error_log('Pemeriksaan data galeri untuk penghapusan gagal: ' . $exception->getMessage());
	}

	if (!$berhasilMemeriksa) {
		$pesan = 'Data galeri gagal diperiksa. Silakan coba lagi.';
		$jenisPesan = 'error';
	} elseif ($gambarLama === null) {
		$pesan = 'Data galeri yang akan dihapus tidak ditemukan.';
		$jenisPesan = 'error';
	} else {
		$berhasilHapus = false;
		try {
			$stmt = $mysqli->prepare('DELETE FROM gallery WHERE id = ?');
			if ($stmt) {
				$stmt->bind_param('i', $idHapus);
				$berhasilHapus = $stmt->execute();
				if (!$berhasilHapus) {
					error_log('Penghapusan data galeri gagal: ' . $stmt->error);
				}
				$stmt->close();
			} else {
				error_log('Penghapusan data galeri gagal: ' . $mysqli->error);
			}
		} catch (mysqli_sql_exception $exception) {
			error_log('Penghapusan data galeri gagal: ' . $exception->getMessage());
		}

		if ($berhasilHapus && hapusFileGaleri($gambarLama)) {
			$pesan = 'Data berhasil dihapus.';
			$jenisPesan = 'success';
		} else {
			$pesan = $berhasilHapus
				? 'Data berhasil dihapus, tetapi file gambar lama gagal dihapus.'
				: 'Data galeri gagal dihapus.';
			$jenisPesan = 'error';
		}
	}

	header('Location: dashboard.php?pesan=' . urlencode($pesan) . '&jenis=' . urlencode($jenisPesan));
	exit;
}

if (isset($_GET['pesan'])) {
	$pesan = $_GET['pesan'];
	$jenisPesan = $_GET['jenis'] ?? '';
}

$dataGaleri = $mysqli->query('SELECT id, file_path, kategori, orientasi, sumber_edit FROM gallery ORDER BY id DESC');
?>

<main class="admin-container">
	<a class="admin-back" href="../index.php">&larr; Kembali ke Portfolio</a>
	<h1 class="admin-title">Admin Dashboard</h1>
	<p class="admin-subtitle">Kelola data section galeri</p>
	<form method="post" action="logout.php">
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($tokenLogout, ENT_QUOTES, 'UTF-8'); ?>">
		<button class="admin-btn secondary" type="submit">Keluar</button>
	</form>

	<?php if ($pesan !== ''): ?>
		<div class="admin-alert <?php echo htmlspecialchars($jenisPesan); ?>">
			<?php echo htmlspecialchars($pesan); ?>
		</div>
	<?php endif; ?>

	<section class="admin-card">
		<h2><?php echo $editData ? 'Ubah Data' : 'Tambah Data'; ?></h2>
		<form class="admin-form" method="post" enctype="multipart/form-data">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($tokenLogout, ENT_QUOTES, 'UTF-8'); ?>">
			<?php if ($editData): ?>
				<input type="hidden" name="id" value="<?php echo (int) $editData['id']; ?>">
			<?php endif; ?>

			<label>
				Pilih File Gambar
				<input type="file" name="unggah_file" accept="image/jpeg,image/png,image/gif,image/webp" <?php echo $editData ? '' : 'required'; ?>>
				<small>Maksimal 5 MB. Format: JPEG, PNG, GIF, atau WebP.</small>
				<?php if ($editData): ?>
					<small>Gambar saat ini: <?php echo htmlspecialchars($editData['file_path'], ENT_QUOTES, 'UTF-8'); ?>. Kosongkan jika tidak ingin mengganti.</small>
				<?php endif; ?>
			</label>

			<label>
				Kategori
				<select name="kategori" required>
					<option value="">Pilih kategori</option>
					<option value="design" <?php echo ($_POST['kategori'] ?? ($editData['kategori'] ?? '')) === 'design' ? 'selected' : ''; ?>>Design</option>
					<option value="photography" <?php echo ($_POST['kategori'] ?? ($editData['kategori'] ?? '')) === 'photography' ? 'selected' : ''; ?>>Photography</option>
				</select>
			</label>

			<label>
				Orientasi
				<select name="orientasi" required>
					<option value="">Pilih orientasi</option>
					<option value="portrait" <?php echo ($_POST['orientasi'] ?? ($editData['orientasi'] ?? '')) === 'portrait' ? 'selected' : ''; ?>>Portrait</option>
					<option value="landscape" <?php echo ($_POST['orientasi'] ?? ($editData['orientasi'] ?? '')) === 'landscape' ? 'selected' : ''; ?>>Landscape</option>
				</select>
			</label>

			<label>
				Sumber Edit
				<select name="sumber_edit" required>
					<option value="">Pilih sumber edit</option>
					<option value="original" <?php echo ($_POST['sumber_edit'] ?? ($editData['sumber_edit'] ?? '')) === 'original' ? 'selected' : ''; ?>>Original</option>
					<option value="ai" <?php echo ($_POST['sumber_edit'] ?? ($editData['sumber_edit'] ?? '')) === 'ai' ? 'selected' : ''; ?>>AI</option>
				</select>
			</label>

			<div class="admin-actions">
				<button class="admin-btn primary" type="submit">
					<?php echo $editData ? 'Simpan Perubahan' : 'Tambah Data'; ?>
				</button>
				<?php if ($editData): ?>
					<a class="admin-btn secondary" href="dashboard.php">Batal</a>
				<?php endif; ?>
			</div>
		</form>
	</section>

	<section class="admin-card">
		<h2>Data Galeri</h2>
		<div class="admin-table-wrap">
			<table class="admin-table">
				<thead>
					<tr>
						<th>ID</th>
						<th>File Path</th>
						<th>Kategori</th>
						<th>Orientasi</th>
						<th>Sumber Edit</th>
						<th>Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if ($dataGaleri && $dataGaleri->num_rows > 0): ?>
					<?php while ($data = $dataGaleri->fetch_assoc()) : ?>
						<tr>
							<td><?php echo (int) $data['id']; ?></td>
							<td><?php echo htmlspecialchars($data['file_path']); ?></td>
							<td><?php echo htmlspecialchars($data['kategori']); ?></td>
							<td><?php echo htmlspecialchars($data['orientasi']); ?></td>
							<td><?php
								$sumberEditLabel = $data['sumber_edit'] === 'original'
									? 'Original'
									: ($data['sumber_edit'] === 'ai' ? 'AI' : 'Belum diklasifikasi');
								echo htmlspecialchars($sumberEditLabel, ENT_QUOTES, 'UTF-8');
							?></td>
							<td class="admin-row-actions">
								<a href="dashboard.php?ubah=<?php echo (int) $data['id']; ?>">Ubah</a>
								<form method="post" action="dashboard.php" onsubmit="return confirm('Hapus data ini?');">
									<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($tokenLogout, ENT_QUOTES, 'UTF-8'); ?>">
									<input type="hidden" name="hapus" value="<?php echo (int) $data['id']; ?>">
									<button class="delete" type="submit">Hapus</button>
								</form>
							</td>
						</tr>
					<?php endwhile; ?>
				<?php else: ?>
					<tr>
						<td colspan="6">Belum ada data galeri.</td>
					</tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>
</main>
</body>
</html>
