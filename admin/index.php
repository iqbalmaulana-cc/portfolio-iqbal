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

// Pesan hasil operasi CRUD
$pesan = '';
$jenisPesan = '';

// Ambil data untuk mode ubah
$editData = null;
if (isset($_GET['ubah'])) {
	$idUbah = (int) $_GET['ubah'];
	$stmt = $mysqli->prepare('SELECT id, nama_file, kategori, jenis, sumber_edit FROM galeri WHERE id = ?');
	$stmt->bind_param('i', $idUbah);
	$stmt->execute();
	$result = $stmt->get_result();
	$editData = $result->fetch_assoc();
	$stmt->close();
}

// Tambah atau ubah data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$kategori = trim($_POST['kategori'] ?? '');
	$jenis = trim($_POST['jenis'] ?? '');
	$sumberEdit = trim($_POST['sumber_edit'] ?? '');
	$folderGaleri = isset($_POST['folder_galeri']) && is_string($_POST['folder_galeri'])
		? trim($_POST['folder_galeri'])
		: '';
	$id = isset($_POST['id']) && is_scalar($_POST['id']) ? (int) $_POST['id'] : 0;
	$namaFile = '';
	$fileTersimpan = '';

	if ($kategori === '' || $jenis === '' || $sumberEdit === '') {
		$pesan = 'Semua kolom wajib diisi.';
		$jenisPesan = 'error';
	} elseif (!in_array($sumberEdit, ['manual', 'ai'], true)) {
		$pesan = 'Pilih sumber edit Manual atau AI.';
		$jenisPesan = 'error';
	} elseif (!in_array($folderGaleri, ['photography', 'desain'], true)) {
		$pesan = 'Pilih folder tujuan galeri yang valid.';
		$jenisPesan = 'error';
	} else {
		$gambarLama = null;

		if ($id > 0) {
			$stmt = null;
			$gagalMemeriksaGambar = false;
			try {
				$stmt = $mysqli->prepare('SELECT nama_file FROM galeri WHERE id = ?');
				if ($stmt) {
					$stmt->bind_param('i', $id);
					if ($stmt->execute()) {
						$result = $stmt->get_result();
						$dataLama = $result->fetch_assoc();
						$gambarLama = $dataLama['nama_file'] ?? null;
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

		$unggahan = $_FILES['nama_file'] ?? null;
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

					$direktoriGaleri = __DIR__ . '/../gallery/' . $folderGaleri;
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
							$namaFile = 'gallery/' . $folderGaleri . '/' . $namaFileAman;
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
					$stmt = $mysqli->prepare('UPDATE galeri SET nama_file = ?, kategori = ?, jenis = ?, sumber_edit = ? WHERE id = ?');
					if ($stmt) {
						$stmt->bind_param('ssssi', $namaFile, $kategori, $jenis, $sumberEdit, $id);
					}
				} else {
					$stmt = $mysqli->prepare('INSERT INTO galeri (nama_file, kategori, jenis, sumber_edit) VALUES (?, ?, ?, ?)');
					if ($stmt) {
						$stmt->bind_param('ssss', $namaFile, $kategori, $jenis, $sumberEdit);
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
	$stmt = $mysqli->prepare('DELETE FROM galeri WHERE id = ?');
	$stmt->bind_param('i', $idHapus);
	$stmt->execute();
	$stmt->close();
	header('Location: index.php?pesan=Data%20berhasil%20dihapus.&jenis=success');
	exit;
}

if (isset($_GET['pesan'])) {
	$pesan = $_GET['pesan'];
	$jenisPesan = $_GET['jenis'] ?? '';
}

$dataGaleri = $mysqli->query('SELECT id, nama_file, kategori, jenis, sumber_edit FROM galeri ORDER BY id DESC');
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
				<input type="file" name="nama_file" accept="image/jpeg,image/png,image/gif,image/webp" <?php echo $editData ? '' : 'required'; ?>>
				<small>Maksimal 5 MB. Format: JPEG, PNG, GIF, atau WebP.</small>
				<?php if ($editData): ?>
					<small>Gambar saat ini: <?php echo htmlspecialchars($editData['nama_file'], ENT_QUOTES, 'UTF-8'); ?>. Kosongkan jika tidak ingin mengganti.</small>
				<?php endif; ?>
			</label>

			<fieldset class="admin-folder-choice">
				<legend>Simpan ke folder</legend>
				<?php
				if (isset($_POST['folder_galeri']) && is_string($_POST['folder_galeri'])) {
					$folderAktif = $_POST['folder_galeri'];
				} else {
					$folderAktif = isset($editData['nama_file']) && strpos($editData['nama_file'], 'gallery/desain/') === 0
						? 'desain'
						: 'photography';
				}
				if (!in_array($folderAktif, ['photography', 'desain'], true)) {
					$folderAktif = 'photography';
				}
				?>
				<label>
					<input type="radio" name="folder_galeri" value="photography" required <?php echo $folderAktif === 'photography' ? 'checked' : ''; ?>>
					Photography
				</label>
				<label>
					<input type="radio" name="folder_galeri" value="desain" required <?php echo $folderAktif === 'desain' ? 'checked' : ''; ?>>
					Desain
				</label>
			</fieldset>

			<label>
				Kategori
				<input type="text" name="kategori" required maxlength="100"
					value="<?php echo htmlspecialchars($editData['kategori'] ?? ''); ?>">
			</label>

			<label>
				Jenis
				<input type="text" name="jenis" required maxlength="100"
					value="<?php echo htmlspecialchars($editData['jenis'] ?? ''); ?>">
			</label>

			<label>
				Sumber Edit
				<select name="sumber_edit" required>
					<option value="">Pilih sumber edit</option>
					<option value="manual" <?php echo isset($editData['sumber_edit']) && $editData['sumber_edit'] === 'manual' ? 'selected' : ''; ?>>Manual</option>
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
						<th>Nama File</th>
						<th>Kategori</th>
						<th>Jenis</th>
						<th>Sumber Edit</th>
						<th>Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if ($dataGaleri && $dataGaleri->num_rows > 0): ?>
					<?php while ($data = $dataGaleri->fetch_assoc()) : ?>
						<tr>
							<td><?php echo (int) $data['id']; ?></td>
							<td><?php echo htmlspecialchars($data['nama_file']); ?></td>
							<td><?php echo htmlspecialchars($data['kategori']); ?></td>
							<td><?php echo htmlspecialchars($data['jenis']); ?></td>
							<td><?php
								$sumberEditLabel = $data['sumber_edit'] === 'manual'
									? 'Manual'
									: ($data['sumber_edit'] === 'ai' ? 'AI' : 'Belum diklasifikasi');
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
