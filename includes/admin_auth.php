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

// Batas maksimal percobaan login gagal dan lama jeda blokir (5 menit)
define('ADMIN_BATAS_GAGAL_LOGIN', 5);
define('ADMIN_JEDA_BLOKIR_LOGIN', 300);

function pathFilePercobaanLoginAdmin()
{
	$ipKlien = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
		? trim($_SERVER['REMOTE_ADDR'])
		: 'unknown';
	if ($ipKlien === '') {
		$ipKlien = 'unknown';
	}

	return rtrim(sys_get_temp_dir(), '/\\')
		. DIRECTORY_SEPARATOR
		. 'portfolio_iqbal_login_'
		. hash('sha256', $ipKlien)
		. '.json';
}

function resetPercobaanLoginAdmin()
{
	unset($_SESSION['admin_login_percobaan']);
	$pathFile = pathFilePercobaanLoginAdmin();
	if (@is_file($pathFile)) {
		@unlink($pathFile);
	}
}

function bacaStatusPercobaanLoginAdmin()
{
	$status = ['gagal' => 0, 'terkunci_sampai' => 0];
	$pathFile = pathFilePercobaanLoginAdmin();

	if (@is_file($pathFile) && @is_readable($pathFile)) {
		$isi = @file_get_contents($pathFile);
		$data = is_string($isi) ? json_decode($isi, true) : null;
		if (is_array($data)) {
			$status['gagal'] = isset($data['gagal']) ? (int) $data['gagal'] : 0;
			$status['terkunci_sampai'] = isset($data['terkunci_sampai']) ? (int) $data['terkunci_sampai'] : 0;
		}
	} elseif (isset($_SESSION['admin_login_percobaan']) && is_array($_SESSION['admin_login_percobaan'])) {
		$status['gagal'] = isset($_SESSION['admin_login_percobaan']['gagal']) ? (int) $_SESSION['admin_login_percobaan']['gagal'] : 0;
		$status['terkunci_sampai'] = isset($_SESSION['admin_login_percobaan']['terkunci_sampai']) ? (int) $_SESSION['admin_login_percobaan']['terkunci_sampai'] : 0;
	}

	// Reset otomatis ketika masa jeda blokir sudah berakhir
	if ($status['terkunci_sampai'] > 0 && time() >= $status['terkunci_sampai']) {
		resetPercobaanLoginAdmin();
		return ['gagal' => 0, 'terkunci_sampai' => 0];
	}

	return $status;
}

function simpanStatusPercobaanLoginAdmin(array $status)
{
	$_SESSION['admin_login_percobaan'] = $status;
	$json = json_encode($status);
	if ($json !== false) {
		@file_put_contents(pathFilePercobaanLoginAdmin(), $json, LOCK_EX);
	}
}

function sisaDetikBlokirLoginAdmin()
{
	$status = bacaStatusPercobaanLoginAdmin();
	$sisa = $status['terkunci_sampai'] - time();
	return $sisa > 0 ? $sisa : 0;
}

function catatGagalLoginAdmin()
{
	$status = bacaStatusPercobaanLoginAdmin();
	$status['gagal']++;
	if ($status['gagal'] >= ADMIN_BATAS_GAGAL_LOGIN) {
		$status['terkunci_sampai'] = time() + ADMIN_JEDA_BLOKIR_LOGIN;
	}
	simpanStatusPercobaanLoginAdmin($status);

	return $status;
}

function formatJedaBlokirLoginAdmin($detik)
{
	$detik = max(1, (int) $detik);
	$menit = intdiv($detik, 60);
	$sisaDetik = $detik % 60;

	if ($menit > 0 && $sisaDetik > 0) {
		return $menit . ' menit ' . $sisaDetik . ' detik';
	}
	if ($menit > 0) {
		return $menit . ' menit';
	}

	return $sisaDetik . ' detik';
}
