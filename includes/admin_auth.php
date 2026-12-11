<?php
function mulaiSesiAdmin()
{
	if (session_status() === PHP_SESSION_ACTIVE) {
		return;
	}

	$httpsAktif = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'secure' => $httpsAktif,
		'httponly' => true,
		'samesite' => 'Lax',
	]);

	if (!session_start()) {
		throw new RuntimeException('Sesi admin gagal dimulai.');
	}
}

function tokenCsrfAdmin()
{
	if (!isset($_SESSION['admin_csrf_token']) || !is_string($_SESSION['admin_csrf_token'])) {
		$_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
	}

	return $_SESSION['admin_csrf_token'];
}

function validasiTokenCsrfAdmin($token)
{
	return is_string($token)
		&& isset($_SESSION['admin_csrf_token'])
		&& is_string($_SESSION['admin_csrf_token'])
		&& hash_equals($_SESSION['admin_csrf_token'], $token);
}

function wajibLoginAdmin()
{
	if (!isset($_SESSION['admin_authenticated']) || $_SESSION['admin_authenticated'] !== true) {
		header('Location: index.php');
		exit;
	}
}
