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
	<link rel="stylesheet" href="../css/responsive.css">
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

function hapusFileAchievement($filePath)
{
	if (!is_string($filePath) || !preg_match('~^assets/achievement/[^/\\\\]+$~D', $filePath)) {
		error_log('Path file achievement tidak valid saat penghapusan.');
		return false;
	}

	$direktoriAssets = realpath(__DIR__ . '/../assets');
	$direktoriAchievement = realpath(__DIR__ . '/../assets/achievement');
	if ($direktoriAchievement === false) {
		return true;
	}
	if ($direktoriAssets === false
		|| strpos($direktoriAchievement, $direktoriAssets . DIRECTORY_SEPARATOR) !== 0) {
		error_log('Direktori achievement berada di luar assets.');
		return false;
	}

	$pathFile = $direktoriAchievement . DIRECTORY_SEPARATOR . substr($filePath, strlen('assets/achievement/'));
	if (!file_exists($pathFile) && !is_link($pathFile)) {
		return true;
	}

	$pathFileNyata = realpath($pathFile);
	if ($pathFileNyata === false
		|| strpos($pathFileNyata, $direktoriAchievement . DIRECTORY_SEPARATOR) !== 0
		|| !is_file($pathFileNyata)) {
		error_log('File achievement berada di luar direktori yang diizinkan atau bukan file biasa.');
		return false;
	}

	if (!unlink($pathFileNyata)) {
		error_log('Penghapusan file achievement gagal: ' . $pathFileNyata);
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

// Tambah atau ubah data galeri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_galeri'])) {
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

$editAchievementData = null;
if (isset($_GET['ubah_achievement']) && is_scalar($_GET['ubah_achievement'])) {
	$idAchievementEdit = (int) $_GET['ubah_achievement'];
	if ($idAchievementEdit > 0) {
		try {
			$stmt = $mysqli->prepare('SELECT id, file_path, header, paragraph FROM achievement WHERE id = ?');
			if ($stmt) {
				$stmt->bind_param('i', $idAchievementEdit);
				if ($stmt->execute()) {
					$result = $stmt->get_result();
					$editAchievementData = $result->fetch_assoc();
					if ($editAchievementData === null) {
						$pesan = 'Data achievement yang akan diubah tidak ditemukan.';
						$jenisPesan = 'error';
					}
				} else {
					$pesan = 'Data achievement gagal diperiksa.';
					$jenisPesan = 'error';
					error_log('Pemeriksaan achievement gagal: ' . $stmt->error);
				}
				$stmt->close();
			} else {
				$pesan = 'Data achievement gagal diperiksa.';
				$jenisPesan = 'error';
				error_log('Pemeriksaan achievement gagal: ' . $mysqli->error);
			}
		} catch (mysqli_sql_exception $exception) {
			$pesan = 'Data achievement gagal diperiksa.';
			$jenisPesan = 'error';
			error_log('Pemeriksaan achievement gagal: ' . $exception->getMessage());
		}
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_achievement'])) {
	$idAchievement = isset($_POST['achievement_id']) && is_scalar($_POST['achievement_id'])
		? (int) $_POST['achievement_id']
		: 0;
	$headerAchievement = isset($_POST['achievement_header']) && is_string($_POST['achievement_header'])
		? trim($_POST['achievement_header'])
		: '';
	$paragraphAchievement = isset($_POST['achievement_paragraph']) && is_string($_POST['achievement_paragraph'])
		? trim($_POST['achievement_paragraph'])
		: '';
	$achievementLama = null;
	$filePathAchievement = '';
	$fileAchievementTersimpan = '';

	if ($idAchievement > 0) {
		$stmt = null;
		try {
			$stmt = $mysqli->prepare('SELECT id, file_path, header, paragraph FROM achievement WHERE id = ?');
			if ($stmt) {
				$stmt->bind_param('i', $idAchievement);
				if ($stmt->execute()) {
					$result = $stmt->get_result();
					$achievementLama = $result->fetch_assoc();
				} else {
					error_log('Pemeriksaan achievement untuk diubah gagal: ' . $stmt->error);
				}
			} else {
				error_log('Pemeriksaan achievement untuk diubah gagal: ' . $mysqli->error);
			}
		} catch (mysqli_sql_exception $exception) {
			error_log('Pemeriksaan achievement untuk diubah gagal: ' . $exception->getMessage());
		}
		if ($stmt instanceof mysqli_stmt) {
			$stmt->close();
		}

		if ($achievementLama === null) {
			$pesan = 'Data achievement yang akan diubah tidak ditemukan.';
			$jenisPesan = 'error';
		} else {
			$editAchievementData = $achievementLama;
			$filePathAchievement = $achievementLama['file_path'];
		}
	}

	$judulTerlaluPanjang = preg_match('/^.{101}/us', $headerAchievement);
	$deskripsiTerlaluPanjang = preg_match('/^.{501}/us', $paragraphAchievement);
	if ($jenisPesan === '' && ($headerAchievement === '' || $judulTerlaluPanjang !== 0)) {
		$pesan = 'Judul achievement wajib diisi dan maksimal 100 karakter.';
		$jenisPesan = 'error';
	} elseif ($jenisPesan === '' && ($paragraphAchievement === '' || $deskripsiTerlaluPanjang !== 0)) {
		$pesan = 'Deskripsi achievement wajib diisi dan maksimal 500 karakter.';
		$jenisPesan = 'error';
	}

	$unggahanAchievement = $_FILES['achievement_image'] ?? null;
	$errorUnggahAchievement = is_array($unggahanAchievement)
		&& isset($unggahanAchievement['error'])
		&& is_int($unggahanAchievement['error'])
		? $unggahanAchievement['error']
		: -1;

	if ($jenisPesan === '' && $errorUnggahAchievement === UPLOAD_ERR_NO_FILE) {
		if ($idAchievement === 0) {
			$pesan = 'Pilih gambar achievement yang akan ditambahkan.';
			$jenisPesan = 'error';
		}
	} elseif ($jenisPesan === '' && $errorUnggahAchievement !== UPLOAD_ERR_OK) {
		switch ($errorUnggahAchievement) {
			case UPLOAD_ERR_INI_SIZE:
			case UPLOAD_ERR_FORM_SIZE:
				$pesan = 'Ukuran file melebihi batas unggahan server.';
				break;
			case UPLOAD_ERR_PARTIAL:
				$pesan = 'File hanya terunggah sebagian. Silakan coba lagi.';
				break;
			default:
				$pesan = 'File gambar gagal diunggah. Silakan coba lagi.';
		}
		$jenisPesan = 'error';
	} elseif ($jenisPesan === '' && $errorUnggahAchievement === UPLOAD_ERR_OK) {
		$batasUkuranAchievement = 5 * 1024 * 1024;
		$ukuranAchievement = isset($unggahanAchievement['size']) && is_int($unggahanAchievement['size'])
			? $unggahanAchievement['size']
			: 0;
		$lokasiSementaraAchievement = isset($unggahanAchievement['tmp_name']) && is_string($unggahanAchievement['tmp_name'])
			? $unggahanAchievement['tmp_name']
			: '';

		if ($ukuranAchievement > $batasUkuranAchievement) {
			$pesan = 'Ukuran gambar maksimal 5 MB.';
			$jenisPesan = 'error';
		} elseif ($lokasiSementaraAchievement === '' || !is_uploaded_file($lokasiSementaraAchievement)) {
			$pesan = 'File gambar tidak valid.';
			$jenisPesan = 'error';
		} else {
			$tipeAchievement = (new finfo(FILEINFO_MIME_TYPE))->file($lokasiSementaraAchievement);
			$detailAchievement = @getimagesize($lokasiSementaraAchievement);
			$ekstensiAchievement = [
				'image/jpeg' => 'jpg',
				'image/png' => 'png',
				'image/gif' => 'gif',
				'image/webp' => 'webp',
			];

			if (!is_string($tipeAchievement)
				|| !isset($ekstensiAchievement[$tipeAchievement])
				|| $detailAchievement === false) {
				$pesan = 'Format gambar harus JPEG, PNG, GIF, atau WebP.';
				$jenisPesan = 'error';
			} else {
				$direktoriAssets = realpath(__DIR__ . '/../assets');
				$direktoriAchievement = __DIR__ . '/../assets/achievement';
				if (!is_dir($direktoriAchievement)
					&& !mkdir($direktoriAchievement, 0755, true)
					&& !is_dir($direktoriAchievement)) {
					$pesan = 'Folder tujuan gambar achievement tidak dapat dibuat.';
					$jenisPesan = 'error';
				} elseif (is_link($direktoriAchievement)) {
					$pesan = 'Folder tujuan gambar achievement tidak valid.';
					$jenisPesan = 'error';
				} else {
					$direktoriAchievementNyata = realpath($direktoriAchievement);
					if ($direktoriAssets === false
						|| $direktoriAchievementNyata === false
						|| strpos($direktoriAchievementNyata, $direktoriAssets . DIRECTORY_SEPARATOR) !== 0) {
						$pesan = 'Folder tujuan gambar achievement tidak valid.';
						$jenisPesan = 'error';
					} else {
						$namaAchievement = 'achievement-' . bin2hex(random_bytes(16)) . '.' . $ekstensiAchievement[$tipeAchievement];
						$tujuanAchievement = $direktoriAchievementNyata . DIRECTORY_SEPARATOR . $namaAchievement;
						if (!move_uploaded_file($lokasiSementaraAchievement, $tujuanAchievement)) {
							$pesan = 'Gambar gagal disimpan ke folder achievement.';
							$jenisPesan = 'error';
						} else {
							$fileAchievementTersimpan = $tujuanAchievement;
							$filePathAchievement = 'assets/achievement/' . $namaAchievement;
						}
					}
				}
			}
		}
	}

	if ($jenisPesan === '') {
		$stmt = null;
		$berhasilSimpanAchievement = false;
		try {
			if ($idAchievement > 0) {
				$stmt = $mysqli->prepare('UPDATE achievement SET file_path = ?, header = ?, paragraph = ? WHERE id = ?');
				if ($stmt) {
					$stmt->bind_param('sssi', $filePathAchievement, $headerAchievement, $paragraphAchievement, $idAchievement);
				}
			} else {
				$stmt = $mysqli->prepare('INSERT INTO achievement (file_path, header, paragraph) VALUES (?, ?, ?)');
				if ($stmt) {
					$stmt->bind_param('sss', $filePathAchievement, $headerAchievement, $paragraphAchievement);
				}
			}

			if ($stmt) {
				$berhasilSimpanAchievement = $stmt->execute();
				if (!$berhasilSimpanAchievement) {
					error_log('Penyimpanan achievement gagal: ' . $stmt->error);
				}
			} else {
				error_log('Penyimpanan achievement gagal: ' . $mysqli->error);
			}
		} catch (mysqli_sql_exception $exception) {
			error_log('Penyimpanan achievement gagal: ' . $exception->getMessage());
		}

		if ($stmt instanceof mysqli_stmt) {
			$stmt->close();
		}

		if ($berhasilSimpanAchievement) {
			if ($idAchievement > 0
				&& $fileAchievementTersimpan !== ''
				&& !hapusFileAchievement($achievementLama['file_path'])) {
				$pesan = 'Achievement berhasil diperbarui, tetapi gambar lama gagal dihapus.';
				$jenisPesan = 'error';
			} else {
				$pesan = $idAchievement > 0 ? 'Achievement berhasil diperbarui.' : 'Achievement berhasil ditambahkan.';
				$jenisPesan = 'success';
			}
		} else {
			$pesan = $idAchievement > 0 ? 'Achievement gagal diperbarui.' : 'Achievement gagal ditambahkan.';
			$jenisPesan = 'error';
			if ($fileAchievementTersimpan !== '' && !unlink($fileAchievementTersimpan)) {
				error_log('Pembersihan gambar achievement setelah kegagalan database gagal: ' . $fileAchievementTersimpan);
			}
		}

		header('Location: dashboard.php?pesan=' . urlencode($pesan) . '&jenis=' . urlencode($jenisPesan));
		exit;
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_achievement'])) {
	$idHapusAchievement = is_scalar($_POST['hapus_achievement'])
		? (int) $_POST['hapus_achievement']
		: 0;
	$filePathHapusAchievement = null;
	$berhasilMemeriksaAchievement = false;

	if ($idHapusAchievement > 0) {
		try {
			$stmt = $mysqli->prepare('SELECT file_path FROM achievement WHERE id = ?');
			if ($stmt) {
				$stmt->bind_param('i', $idHapusAchievement);
				$berhasilMemeriksaAchievement = $stmt->execute();
				if ($berhasilMemeriksaAchievement) {
					$result = $stmt->get_result();
					$dataHapusAchievement = $result->fetch_assoc();
					$filePathHapusAchievement = $dataHapusAchievement['file_path'] ?? null;
				} else {
					error_log('Pemeriksaan achievement untuk penghapusan gagal: ' . $stmt->error);
				}
				$stmt->close();
			} else {
				error_log('Pemeriksaan achievement untuk penghapusan gagal: ' . $mysqli->error);
			}
		} catch (mysqli_sql_exception $exception) {
			error_log('Pemeriksaan achievement untuk penghapusan gagal: ' . $exception->getMessage());
		}
	}

	if ($idHapusAchievement <= 0 || !$berhasilMemeriksaAchievement) {
		$pesan = 'Data achievement gagal diperiksa.';
		$jenisPesan = 'error';
	} elseif ($filePathHapusAchievement === null) {
		$pesan = 'Data achievement yang akan dihapus tidak ditemukan.';
		$jenisPesan = 'error';
	} else {
		$berhasilHapusAchievement = false;
		try {
			$stmt = $mysqli->prepare('DELETE FROM achievement WHERE id = ?');
			if ($stmt) {
				$stmt->bind_param('i', $idHapusAchievement);
				$berhasilHapusAchievement = $stmt->execute();
				if (!$berhasilHapusAchievement) {
					error_log('Penghapusan achievement gagal: ' . $stmt->error);
				}
				$stmt->close();
			} else {
				error_log('Penghapusan achievement gagal: ' . $mysqli->error);
			}
		} catch (mysqli_sql_exception $exception) {
			error_log('Penghapusan achievement gagal: ' . $exception->getMessage());
		}

		if ($berhasilHapusAchievement && hapusFileAchievement($filePathHapusAchievement)) {
			$pesan = 'Achievement berhasil dihapus.';
			$jenisPesan = 'success';
		} elseif ($berhasilHapusAchievement) {
			$pesan = 'Achievement berhasil dihapus, tetapi file gambar lama gagal dihapus.';
			$jenisPesan = 'error';
		} else {
			$pesan = 'Achievement gagal dihapus.';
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
$dataAchievement = false;
try {
	$dataAchievement = $mysqli->query('SELECT id, file_path, header, paragraph FROM achievement ORDER BY id ASC');
	if ($dataAchievement === false) {
		error_log('Pemuatan data achievement pada dashboard gagal: ' . $mysqli->error);
		$pesan = 'Data achievement gagal dimuat. Pastikan tabel achievement sudah tersedia.';
		$jenisPesan = 'error';
	}
} catch (mysqli_sql_exception $exception) {
	error_log('Pemuatan data achievement pada dashboard gagal: ' . $exception->getMessage());
	$pesan = 'Data achievement gagal dimuat. Pastikan tabel achievement sudah tersedia.';
	$jenisPesan = 'error';
}
?>

<main class="admin-container">
	<a class="admin-back" href="../index.php">&larr; Kembali ke Portfolio</a>
	<h1 class="admin-title">Admin Dashboard</h1>
	<p class="admin-subtitle">Kelola data section galeri dan achievement</p>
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
			<input type="hidden" name="simpan_galeri" value="1">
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
				<tbody data-stagger>
				<?php if ($dataGaleri && $dataGaleri->num_rows > 0): ?>
					<?php while ($data = $dataGaleri->fetch_assoc()) : ?>
						<tr data-stagger-item>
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

	<section class="admin-card">
		<h2><?php echo $editAchievementData ? 'Ubah Achievement' : 'Tambah Achievement'; ?></h2>
		<form class="admin-form" method="post" enctype="multipart/form-data">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($tokenLogout, ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="simpan_achievement" value="1">
			<?php if ($editAchievementData): ?>
				<input type="hidden" name="achievement_id" value="<?php echo (int) $editAchievementData['id']; ?>">
			<?php endif; ?>

			<label>
				Judul
				<input
					type="text"
					name="achievement_header"
					maxlength="100"
					required
					value="<?php echo htmlspecialchars(
						is_string($_POST['achievement_header'] ?? null)
							? $_POST['achievement_header']
							: ($editAchievementData['header'] ?? ''),
						ENT_QUOTES,
						'UTF-8'
					); ?>">
				<small>Maksimal 100 karakter.</small>
			</label>

			<label>
				Deskripsi
				<textarea name="achievement_paragraph" maxlength="500" required><?php echo htmlspecialchars(
					is_string($_POST['achievement_paragraph'] ?? null)
						? $_POST['achievement_paragraph']
						: ($editAchievementData['paragraph'] ?? ''),
					ENT_QUOTES,
					'UTF-8'
				); ?></textarea>
				<small>Maksimal 500 karakter.</small>
			</label>

			<label>
				Pilih File Gambar
				<input type="file" name="achievement_image" accept="image/jpeg,image/png,image/gif,image/webp" <?php echo $editAchievementData ? '' : 'required'; ?>>
				<small>Maksimal 5 MB. Format: JPEG, PNG, GIF, atau WebP.</small>
				<?php if ($editAchievementData): ?>
					<small>Gambar saat ini: <?php echo htmlspecialchars($editAchievementData['file_path'], ENT_QUOTES, 'UTF-8'); ?>. Kosongkan jika tidak ingin mengganti.</small>
				<?php endif; ?>
			</label>

			<div class="admin-actions">
				<button class="admin-btn primary" type="submit">
					<?php echo $editAchievementData ? 'Simpan Perubahan' : 'Tambah Achievement'; ?>
				</button>
				<?php if ($editAchievementData): ?>
					<a class="admin-btn secondary" href="dashboard.php">Batal</a>
				<?php endif; ?>
			</div>
		</form>
	</section>

	<section class="admin-card">
		<h2>Data Achievement</h2>
		<div class="admin-table-wrap">
			<table class="admin-table">
				<thead>
					<tr>
						<th>ID</th>
						<th>Gambar</th>
						<th>Judul</th>
						<th>Deskripsi</th>
						<th>Aksi</th>
					</tr>
				</thead>
				<tbody data-stagger>
				<?php if ($dataAchievement instanceof mysqli_result && $dataAchievement->num_rows > 0): ?>
					<?php while ($data = $dataAchievement->fetch_assoc()): ?>
						<tr data-stagger-item>
							<td><?php echo (int) $data['id']; ?></td>
							<td>
								<button class="image-preview-trigger admin-image-preview-trigger" type="button" data-image-preview aria-haspopup="dialog" aria-label="Buka pratinjau: <?php echo htmlspecialchars($data['header'], ENT_QUOTES, 'UTF-8'); ?>">
								<img
									class="achievement-admin-thumb"
									src="../<?php echo htmlspecialchars($data['file_path'], ENT_QUOTES, 'UTF-8'); ?>"
									alt="<?php echo htmlspecialchars($data['header'], ENT_QUOTES, 'UTF-8'); ?>">
								</button>
							</td>
							<td><?php echo htmlspecialchars($data['header'], ENT_QUOTES, 'UTF-8'); ?></td>
							<td class="achievement-admin-description"><?php echo nl2br(htmlspecialchars($data['paragraph'], ENT_QUOTES, 'UTF-8')); ?></td>
							<td class="admin-row-actions">
								<a href="dashboard.php?ubah_achievement=<?php echo (int) $data['id']; ?>">Ubah</a>
								<form method="post" action="dashboard.php" onsubmit="return confirm('Hapus achievement ini?');">
									<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($tokenLogout, ENT_QUOTES, 'UTF-8'); ?>">
									<button class="delete" type="submit" name="hapus_achievement" value="<?php echo (int) $data['id']; ?>">Hapus</button>
								</form>
							</td>
						</tr>
					<?php endwhile; ?>
				<?php elseif ($dataAchievement instanceof mysqli_result): ?>
					<tr>
						<td colspan="5">Belum ada data achievement.</td>
					</tr>
				<?php else: ?>
					<tr>
						<td colspan="5">Data achievement gagal dimuat.</td>
					</tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>
</main>
<dialog class="image-preview-dialog" id="imagePreviewDialog" aria-label="Pratinjau gambar">
	<button class="image-preview-close" type="button" aria-label="Tutup pratinjau">Tutup</button>
	<img class="image-preview-content" id="imagePreviewContent" alt="">
</dialog>
<script src="../js/site-motion.js"></script>
</body>
</html>
