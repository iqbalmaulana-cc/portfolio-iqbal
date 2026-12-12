# Konfigurasi Database & Login Admin

Aplikasi membaca konfigurasi database dan kredensial login admin melalui `includes/config.php` dengan urutan prioritas berikut:

1. Satu file konfigurasi di **luar `public_html`** (atau satu tingkat di atas folder proyek):
   - `../portfolio-config.php`
   - `../config.php`
2. Environment variable (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`).
3. Khusus database di lokal XAMPP (jika file konfigurasi di luar folder proyek belum dibuat): otomatis memakai `localhost`, user `root`, password kosong, dan database `db_portfolio`.

Jalankan `database/database.sql` pada database yang dikonfigurasi untuk membuat tabel `gallery` dan `achievement`. Keduanya dapat dikelola dari dashboard admin.

## 1. Membuat Hash Password Admin

Buat hash password menggunakan PHP (jangan menulis password polos di file konfigurasi maupun repositori):

```powershell
& 'C:\xampp\php\php.exe' -r "echo password_hash('PASSWORD_ADMIN_ANDA', PASSWORD_DEFAULT), PHP_EOL;"
```

## 2. Pengaturan di cPanel (Satu File di Luar `public_html`)

Salin `config.example.php` ke direktori akun cPanel Anda di luar `public_html` (misalnya `/home/USERNAME_CPANEL/config.php`), lalu isi dengan kredensial database cPanel dan hash password admin:

```php
<?php
return [
	'db_host' => 'localhost',
	'db_user' => 'USERNAME_CPANEL_DBUSER',
	'db_pass' => 'PASSWORD_DATABASE_ANDA',
	'db_name' => 'USERNAME_CPANEL_DBNAME',
	'admin_username' => 'admin@example.com',
	'admin_password_hash' => 'HASH_YANG_DIHASILKAN_PHP',
];
```

## 3. Pengaturan Alternatif di Apache XAMPP (Environment Variable)

Jika di XAMPP lokal Anda ingin tetap memakai environment variable Apache untuk login admin, atur di blok `<Directory>` pada konfigurasi Apache:

```apache
<IfModule env_module>
    <Directory "C:/xampp/htdocs/portfolio-iqbal">
        SetEnv ADMIN_USERNAME "admin@example.com"
        SetEnv ADMIN_PASSWORD_HASH "HASH_YANG_DIHASILKAN_PHP"
    </Directory>
</IfModule>
```

Atau salin `config.example.php` menjadi `C:\xampp\htdocs\portfolio-config.php` (di luar folder proyek) agar konfigurasi database dan login admin lokal terbaca dari satu tempat.

Restart Apache setelah mengubah konfigurasi Apache. Jangan menyimpan password asli, email pribadi sensitif, atau hash kredensial di repository Git. Login admin juga dibatasi maksimal 5 kali percobaan gagal dengan jeda blokir sementara 5 menit.
