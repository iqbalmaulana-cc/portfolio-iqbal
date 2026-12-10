<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/x-icon" href="../assets/favicon/favicon.ico">
	<link rel="icon" type="image/png" sizes="16x16" href="../assets/favicon/favicon-16x16.png">
	<link rel="icon" type="image/png" sizes="32x32" href="../assets/favicon/favicon-32x32.png">
	<link rel="apple-touch-icon" sizes="180x180" href="../assets/favicon/apple-touch-icon.png">
	<link rel="manifest" href="../assets/favicon/site.webmanifest">
	<title>Dashboard Admin | Portfolio Iqbal</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Libertinus+Sans:ital,wght@0,400;0,700;1,400&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin-body">
<?php
require_once __DIR__ . '/../includes/koneksi.php';

function galleryGenerateFileToken()
{
	if (function_exists('random_bytes')) {
		try {
			return bin2hex(random_bytes(8));
		} catch (Exception $exception) {
			error_log('Pembuatan token gambar gagal: ' . $exception->getMessage());
			return false;
		}
	}

	if (!function_exists('openssl_random_pseudo_bytes')) {
		return false;
	}

	$kuatSecaraKriptografis = false;
	$bytes = openssl_random_pseudo_bytes(8, $kuatSecaraKriptografis);
	if ($bytes === false || !$kuatSecaraKriptografis) {
		return false;
	}

	return bin2hex($bytes);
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

// Tambah atau ubah data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$kategori = isset($_POST['kategori']) && is_string($_POST['kategori']) ? trim($_POST['kategori']) : '';
	$orientasi = isset($_POST['orientasi']) && is_string($_POST['orientasi']) ? trim($_POST['orientasi']) : '';
	$sumberEdit = isset($_POST['sumber_edit']) && is_string($_POST['sumber_edit']) ? trim($_POST['sumber_edit']) : '';
	$id = isset($_POST['id']) && is_scalar($_POST['id']) ? (int) $_POST['id'] : 0;
	$filePath = '';
	$fileTersimpan = '';

	if (!in_array($kategori, ['design', 'photography'], true)
		|| !in_array($orientasi, ['portrait', 'landscape'], true)
		|| !in_array($sumberEdit, ['original', 'ai'], true)) {
		$pesan = 'Semua kolom wajib diisi.';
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
						$gambarLama = isset($dataLama['file_path']) ? $dataLama['file_path'] : null;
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

		$unggahan = isset($_FILES['file_path']) ? $_FILES['file_path'] : null;
		$errorUnggah = is_array($unggahan) && isset($unggahan['error']) && is_int($unggahan['error'])
			? $unggahan['error']
			: -1;

		if ($jenisPesan === '' && $errorUnggah === UPLOAD_ERR_NO_FILE) {
			if ($id > 0) {
				$filePath = $gambarLama;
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

					$direktoriGaleri = __DIR__ . '/../assets/gallery';
					if (!is_dir($direktoriGaleri) && !mkdir($direktoriGaleri, 0755, true) && !is_dir($direktoriGaleri)) {
						$pesan = 'Folder tujuan gambar tidak dapat dibuat.';
						$jenisPesan = 'error';
					} else {
						$tokenFile = galleryGenerateFileToken();
						if ($tokenFile === false) {
							$pesan = 'Nama file gambar gagal dibuat. Silakan coba lagi.';
							$jenisPesan = 'error';
						} else {
							$namaFileAman = $namaAman . '-' . $tokenFile . '.' . $ekstensiGambar[$tipeGambar];
							$tujuanFile = $direktoriGaleri . DIRECTORY_SEPARATOR . $namaFileAman;

							if (file_exists($tujuanFile)) {
								$pesan = 'Nama file gambar bentrok. Silakan unggah kembali.';
								$jenisPesan = 'error';
							} elseif (!move_uploaded_file($lokasiSementara, $tujuanFile)) {
								$pesan = 'Gambar gagal disimpan ke folder galeri.';
								$jenisPesan = 'error';
							} else {
								$fileTersimpan = $tujuanFile;
								$filePath = 'assets/gallery/' . $namaFileAman;
							}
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
						$stmt->bind_param('ssssi', $filePath, $kategori, $orientasi, $sumberEdit, $id);
					}
				} else {
					$stmt = $mysqli->prepare('INSERT INTO gallery (file_path, kategori, orientasi, sumber_edit) VALUES (?, ?, ?, ?)');
					if ($stmt) {
						$stmt->bind_param('ssss', $filePath, $kategori, $orientasi, $sumberEdit);
					}
				}

				if ($stmt) {
					$berhasilSimpan = $stmt->execute();
				}
			} catch (mysqli_sql_exception $exception) {
				error_log('Penyimpanan data galeri gagal: ' . $exception->getMessage());
			}

			if ($berhasilSimpan) {
				$pesan = $id > 0 ? 'Data berhasil diperbarui.' : 'Data berhasil ditambahkan.';
				$jenisPesan = 'success';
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

			header('Location: index.php?pesan=' . urlencode($pesan) . '&jenis=' . urlencode($jenisPesan));
			exit;
		}
	}
}

// Hapus data
if (isset($_GET['hapus'])) {
	$idHapus = (int) $_GET['hapus'];
	$stmt = $mysqli->prepare('DELETE FROM gallery WHERE id = ?');
	$stmt->bind_param('i', $idHapus);
	$stmt->execute();
	$stmt->close();
	header('Location: index.php?pesan=Data%20berhasil%20dihapus.&jenis=success');
	exit;
}

if (isset($_GET['pesan'])) {
	$pesan = $_GET['pesan'];
	$jenisPesan = isset($_GET['jenis']) ? $_GET['jenis'] : '';
}

$dataGaleri = $mysqli->query('SELECT id, file_path, kategori, orientasi, sumber_edit FROM gallery ORDER BY id DESC');
?>

<main class="admin-container">
	<a class="admin-back" href="../index.php">&larr; Kembali ke Portfolio</a>
	<h1 class="admin-title">Admin Dashboard</h1>
	<p class="admin-subtitle">Kelola data section galeri</p>

	<?php if ($pesan !== ''): ?>
		<div class="admin-alert <?php echo htmlspecialchars($jenisPesan); ?>">
			<?php echo htmlspecialchars($pesan); ?>
		</div>
	<?php endif; ?>

	<section class="admin-card">
		<h2><?php echo $editData ? 'Ubah Data' : 'Tambah Data'; ?></h2>
		<form class="admin-form" method="post" enctype="multipart/form-data">
			<?php if ($editData): ?>
				<input type="hidden" name="id" value="<?php echo (int) $editData['id']; ?>">
			<?php endif; ?>

			<label>
				Pilih File Gambar
				<input type="file" name="file_path" accept="image/jpeg,image/png,image/gif,image/webp" <?php echo $editData ? '' : 'required'; ?>>
				<small>Maksimal 5 MB. Format: JPEG, PNG, GIF, atau WebP.</small>
				<?php if ($editData): ?>
					<small>Gambar saat ini: <?php echo htmlspecialchars($editData['file_path'], ENT_QUOTES, 'UTF-8'); ?>. Kosongkan jika tidak ingin mengganti.</small>
				<?php endif; ?>
			</label>

			<label>
				Kategori
				<select name="kategori" required>
					<option value="">Pilih kategori</option>
					<option value="design" <?php echo isset($editData['kategori']) && $editData['kategori'] === 'design' ? 'selected' : ''; ?>>Design</option>
					<option value="photography" <?php echo isset($editData['kategori']) && $editData['kategori'] === 'photography' ? 'selected' : ''; ?>>Photography</option>
				</select>
			</label>

			<label>
				Orientasi
				<select name="orientasi" required>
					<option value="">Pilih orientasi</option>
					<option value="portrait" <?php echo isset($editData['orientasi']) && $editData['orientasi'] === 'portrait' ? 'selected' : ''; ?>>Portrait</option>
					<option value="landscape" <?php echo isset($editData['orientasi']) && $editData['orientasi'] === 'landscape' ? 'selected' : ''; ?>>Landscape</option>
				</select>
			</label>

			<label>
				Sumber Edit
				<select name="sumber_edit" required>
					<option value="">Pilih sumber edit</option>
					<option value="original" <?php echo isset($editData['sumber_edit']) && $editData['sumber_edit'] === 'original' ? 'selected' : ''; ?>>Original</option>
					<option value="ai" <?php echo isset($editData['sumber_edit']) && $editData['sumber_edit'] === 'ai' ? 'selected' : ''; ?>>AI</option>
				</select>
			</label>

			<div class="admin-actions">
				<button class="admin-btn primary" type="submit">
					<?php echo $editData ? 'Simpan Perubahan' : 'Tambah Data'; ?>
				</button>
				<?php if ($editData): ?>
					<a class="admin-btn secondary" href="index.php">Batal</a>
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
								$sumberEditLabel = $data['sumber_edit'] === 'original' ? 'Original' : 'AI';
								echo htmlspecialchars($sumberEditLabel, ENT_QUOTES, 'UTF-8');
							?></td>
							<td class="admin-row-actions">
								<a href="index.php?ubah=<?php echo (int) $data['id']; ?>">Ubah</a>
								<a class="delete" href="index.php?hapus=<?php echo (int) $data['id']; ?>"
									onclick="return confirm('Hapus data ini?');">Hapus</a>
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
