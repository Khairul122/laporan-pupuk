<?php

declare(strict_types=1);

$cookieFile = tempnam(sys_get_temp_dir(), 'cook');

// 1. Ambil halaman login dan ekstrak token CSRF
$ch = curl_init('http://localhost/laporan-pupuk/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
$html = curl_exec($ch);

preg_match('/name="_csrf_token" value="([^"]+)"/', $html, $matches);
$csrf = $matches[1] ?? '';
echo "CSRF token: {$csrf}\n";

// 2. Kirim POST login admin
curl_setopt($ch, CURLOPT_URL, 'http://localhost/laporan-pupuk/login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    '_csrf_token' => $csrf,
    'username'    => 'admin',
    'password'    => 'Admin#2026',
]));
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_HEADER, true);

$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
echo "Login HTTP Code: {$httpCode}\n";

preg_match('/Location: ([^\r\n]+)/i', $res, $loc);
$location = $loc[1] ?? 'None';
echo "Redirect Location: {$location}\n";

assert($httpCode === 302, "Login harus redirect (302)");
assert(str_contains($location, '/profil/password'), "Admin harus diarahkan ke /profil/password karena must_change_password=1");

// 3. Ikuti redirect ke /profil/password
curl_setopt($ch, CURLOPT_URL, 'http://localhost' . $location);
curl_setopt($ch, CURLOPT_POST, false);
curl_setopt($ch, CURLOPT_HTTPGET, true);
$pwPage = curl_exec($ch);
$pwCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
echo "Password Page HTTP Code: {$pwCode}\n";
assert($pwCode === 200, "Halaman ubah password harus 200 OK");

@unlink($cookieFile);
echo "=== HTTP LOGIN & PASSWORD REDIRECT TEST: SUKSES 100% ===\n";
