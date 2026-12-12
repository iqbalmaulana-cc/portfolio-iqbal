<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/config.php';
mulaiSesiAdmin();

if (isset($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true) {
	header('Location: dashboard.php');
	exit;
}

$pesan = '';
$tokenCsrf = tokenCsrfAdmin();

// Ambil kredensial admin dari file konfigurasi di luar public_html atau environment
$konfigurasi = muatKonfigurasiAplikasi();
$usernameAdmin = $konfigurasi['admin_username'];
$hashPasswordAdmin = $konfigurasi['admin_password_hash'];
$konfigurasiValid = is_string($usernameAdmin)
	&& $usernameAdmin !== ''
	&& is_string($hashPasswordAdmin)
	&& $hashPasswordAdmin !== ''
	&& (password_get_info($hashPasswordAdmin)['algo'] ?? null) !== null;

$sisaBlokir = sisaDetikBlokirLoginAdmin();
if ($sisaBlokir > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
	$pesan = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . formatJedaBlokirLoginAdmin($sisaBlokir) . '.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!validasiTokenCsrfAdmin($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		$pesan = 'Permintaan login tidak valid. Muat ulang halaman dan coba lagi.';
	} elseif ($sisaBlokir > 0) {
		http_response_code(429);
		$pesan = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . formatJedaBlokirLoginAdmin($sisaBlokir) . '.';
	} elseif (!isset($_POST['username'], $_POST['password'])
		|| !is_string($_POST['username'])
		|| !is_string($_POST['password'])
		|| $_POST['username'] === ''
		|| $_POST['password'] === '') {
		$pesan = 'Username dan password wajib diisi.';
	} elseif (!$konfigurasiValid) {
		error_log('Login admin belum dikonfigurasi: admin_username atau admin_password_hash tidak valid.');
		$pesan = 'Login admin belum dikonfigurasi. Hubungi administrator.';
	} elseif (hash_equals($usernameAdmin, $_POST['username']) && password_verify($_POST['password'], $hashPasswordAdmin)) {
		resetPercobaanLoginAdmin();
		if (!session_regenerate_id(true)) {
			error_log('Regenerasi ID sesi admin gagal saat login.');
			$pesan = 'Login gagal. Silakan coba lagi.';
		} else {
			$_SESSION['admin_authenticated'] = true;
			$_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
			header('Location: dashboard.php');
			exit;
		}
	} else {
		$statusGagal = catatGagalLoginAdmin();
		if ($statusGagal['terkunci_sampai'] > time()) {
			http_response_code(429);
			$sisaDetik = $statusGagal['terkunci_sampai'] - time();
			$pesan = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . formatJedaBlokirLoginAdmin($sisaDetik) . '.';
		} else {
			$sisaPercobaan = max(0, ADMIN_BATAS_GAGAL_LOGIN - $statusGagal['gagal']);
			$pesan = 'Username atau password salah. Sisa percobaan: ' . $sisaPercobaan . '.';
		}
	}
}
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
	<title>Login Admin | Portfolio Iqbal</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Libertinus+Sans:ital,wght@0,400;0,700;1,400&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/responsive.css">
	<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-body admin-login-body">
<main class="admin-container admin-login-container">
	<a class="admin-back" href="../index.php">&larr; Kembali ke Portfolio</a>
	<section class="admin-card">
		<h1 class="admin-title">Login Admin</h1>
		<p class="admin-subtitle">Masuk untuk mengelola galeri.</p>

		<?php if (isset($_GET['logout'])): ?>
			<div class="admin-alert success">Anda telah logout.</div>
		<?php endif; ?>

		<?php if ($pesan !== ''): ?>
			<div class="admin-alert error"><?php echo htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
		<?php endif; ?>

		<form class="admin-form admin-login-form" method="post" action="index.php">
			<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8'); ?>">
			<label>
				Username
				<input type="text" name="username" autocomplete="username" required>
			</label>
			<label>
				Password
				<input type="password" name="password" autocomplete="current-password" required>
			</label>
			<div class="admin-actions">
				<button class="admin-btn primary" type="submit">Masuk</button>
			</div>
		</form>
	</section>
</main>
</body>
</html>
