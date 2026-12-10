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

// Ambil daftar gambar yang tersedia di folder galeri
$daftarGambar = [];
$fileGambar = glob(__DIR__ . '/../gallery/photography/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);

if ($fileGambar !== false) {
	foreach ($fileGambar as $file) {
		if (is_file($file)) {
			$daftarGambar[] = 'gallery/photography/' . basename($file);
		}
	}
}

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
	$namaFile = trim($_POST['nama_file'] ?? '');
	$kategori = trim($_POST['kategori'] ?? '');
	$jenis = trim($_POST['jenis'] ?? '');
	$sumberEdit = trim($_POST['sumber_edit'] ?? '');

	if ($namaFile === '' || $kategori === '' || $jenis === '' || $sumberEdit === '') {
		$pesan = 'Semua kolom wajib diisi.';
		$jenisPesan = 'error';
	} elseif (!in_array($sumberEdit, ['manual', 'ai'], true)) {
		$pesan = 'Pilih sumber edit Manual atau AI.';
		$jenisPesan = 'error';
	} elseif (!in_array($namaFile, $daftarGambar, true)) {
		$pesan = 'Pilih gambar yang tersedia di folder galeri.';
		$jenisPesan = 'error';
	} elseif (isset($_POST['id']) && (int) $_POST['id'] > 0) {
		$id = (int) $_POST['id'];
		$stmt = $mysqli->prepare('UPDATE galeri SET nama_file = ?, kategori = ?, jenis = ?, sumber_edit = ? WHERE id = ?');
		$stmt->bind_param('ssssi', $namaFile, $kategori, $jenis, $sumberEdit, $id);

		if ($stmt->execute()) {
			$pesan = 'Data berhasil diperbarui.';
			$jenisPesan = 'success';
		} else {
			$pesan = 'Data gagal diperbarui.';
			$jenisPesan = 'error';
		}
		$stmt->close();
		header('Location: index.php?pesan=' . urlencode($pesan) . '&jenis=' . urlencode($jenisPesan));
		exit;
	} else {
		$stmt = $mysqli->prepare('INSERT INTO galeri (nama_file, kategori, jenis, sumber_edit) VALUES (?, ?, ?, ?)');
		$stmt->bind_param('ssss', $namaFile, $kategori, $jenis, $sumberEdit);

		if ($stmt->execute()) {
			$pesan = 'Data berhasil ditambahkan.';
			$jenisPesan = 'success';
		} else {
			$pesan = 'Data gagal ditambahkan.';
			$jenisPesan = 'error';
		}
		$stmt->close();
		header('Location: index.php?pesan=' . urlencode($pesan) . '&jenis=' . urlencode($jenisPesan));
		exit;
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
		<form class="admin-form" method="post">
			<?php if ($editData): ?>
				<input type="hidden" name="id" value="<?php echo (int) $editData['id']; ?>">
			<?php endif; ?>

			<label>
				Pilih Gambar
				<select name="nama_file" required>
					<option value="">Pilih gambar dari galeri</option>
					<?php foreach ($daftarGambar as $gambar): ?>
						<option value="<?php echo htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
							<?php echo isset($editData['nama_file']) && $editData['nama_file'] === $gambar ? 'selected' : ''; ?>>
							<?php echo htmlspecialchars(basename($gambar), ENT_QUOTES, 'UTF-8'); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>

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
