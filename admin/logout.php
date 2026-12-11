<?php
require_once __DIR__ . '/../includes/admin_auth.php';
mulaiSesiAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Allow: POST');
	http_response_code(405);
	exit('Metode logout tidak diizinkan.');
}

if (!validasiTokenCsrfAdmin($_POST['csrf_token'] ?? null)) {
	http_response_code(403);
	exit('Token CSRF tidak valid.');
}

$_SESSION = [];
$parameterCookie = session_get_cookie_params();
if (!session_destroy()) {
	error_log('Penghentian sesi admin gagal saat logout.');
	http_response_code(500);
	exit('Logout gagal. Silakan coba lagi.');
}

if (!setcookie(session_name(), '', [
	'expires' => time() - 42000,
	'path' => $parameterCookie['path'],
	'domain' => $parameterCookie['domain'],
	'secure' => $parameterCookie['secure'],
	'httponly' => $parameterCookie['httponly'],
	'samesite' => $parameterCookie['samesite'] ?? 'Lax',
])) {
	error_log('Penghapusan cookie sesi admin gagal saat logout.');
	http_response_code(500);
	exit('Logout gagal. Silakan coba lagi.');
}

header('Location: index.php?logout=1');
exit;
