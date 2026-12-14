# Portfolio Iqbal

Ini website portofolio Iqbal Maulana Alfiqi. Di sini kamu bisa melihat profil, pengalaman, keahlian, pencapaian, galeri karya, dan kontak. Isi galeri dan pencapaian bisa dikelola lewat dashboard admin.

## Fitur

- Navigasi satu halaman ke Home, About, Achievements, Gallery, dan Contact.
- Tampilan yang menyesuaikan layar desktop dan ponsel.
- Bagian pengalaman, keahlian, creative tools, serta AI dan workflow.
- Admin bisa menambah, mengubah, dan menghapus pencapaian serta karya di galeri.
- Galeri mengelompokkan karya ke Design atau Photography, dengan orientasi Portrait atau Landscape.
- JavaScript mengatur menu ponsel, carousel, animasi saat menggulir, pengurutan galeri, dan pratinjau gambar.
- Login admin memakai hash password, token CSRF, dan batas percobaan login.

## Teknologi

- PHP native dan MySQL dengan `mysqli`.
- HTML5, CSS3, dan JavaScript murni.
- Proyek ini tidak memakai package manager atau proses build frontend.

## Struktur proyek

```text
portfolio-iqbal/
|-- admin/                  # Halaman masuk, dashboard, dan gaya admin
|-- assets/                 # Gambar, ikon, favicon, dan unggahan
|   |-- gallery/            # Gambar galeri
|   `-- achievement/        # Dibuat saat gambar pencapaian diunggah
|-- css/                    # Gaya utama dan responsif
|-- database/database.sql   # Struktur tabel gallery dan achievement
|-- docs/                   # Dokumentasi tambahan
|-- includes/               # Konfigurasi, koneksi database, dan autentikasi admin
|-- js/script.js            # Interaksi halaman
|-- index.php               # Halaman portofolio
`-- portfolio-config.php    # Contoh konfigurasi, tanpa kredensial asli
```

## Persyaratan

- Server web dengan PHP dan ekstensi `mysqli` aktif.
- MySQL atau MariaDB.
- Apache dan MySQL jika menggunakan XAMPP.
- Izin tulis pada folder `assets/` agar dashboard bisa menyimpan gambar.

## Menjalankan secara lokal dengan XAMPP

1. Simpan folder proyek di `C:\xampp\htdocs\portfolio-iqbal`.
2. Jalankan Apache dan MySQL lewat XAMPP Control Panel.
3. Buka phpMyAdmin, lalu buat database `db_portfolio`.
4. Pilih database itu dan impor `database/database.sql` untuk membuat tabel `gallery` dan `achievement`.
5. Jika belum ada file konfigurasi eksternal, aplikasi memakai pengaturan database lokal: host `localhost`, user `root`, password kosong, dan database `db_portfolio`.
6. Atur login admin. Lihat bagian [Konfigurasi aplikasi](#konfigurasi-aplikasi).
7. Buka `http://localhost/portfolio-iqbal/` di browser.

Jika koneksi atau query database gagal, halaman portofolio masih bisa dibuka, tetapi data galeri dan pencapaian tidak muncul. Dashboard hanya bisa digunakan saat koneksi database berhasil.

## Konfigurasi aplikasi

Aplikasi mencari pengaturan database dan admin di file konfigurasi eksternal, lalu di variabel lingkungan. Jika belum ada file konfigurasi eksternal, aplikasi juga memakai pengaturan database default XAMPP lokal.

Login admin tidak punya nilai default. Isi `admin_username` dan `admin_password_hash` sebelum mencoba masuk.

File konfigurasi yang dicari bernama `portfolio-config.php` atau `config.php`. Aplikasi mencarinya di direktori induk yang ditentukan dalam `includes/config.php`.

Untuk lokasi XAMPP pada panduan ini, simpan file tersebut di `C:\xampp\htdocs\portfolio-config.php`, di luar folder proyek. Kamu bisa menyalin contoh `portfolio-config.php` dari folder proyek, lalu mengganti nilainya:

```php
<?php
return [
    'db_host' => 'localhost',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'db_portfolio',
    'admin_username' => 'admin@example.com',
    'admin_password_hash' => 'GANTI_DENGAN_HASH_PASSWORD',
];
```

Buat hash password admin dengan PHP. Di PowerShell pada instalasi XAMPP standar, jalankan:

```powershell
& 'C:\xampp\php\php.exe' -r "echo password_hash('PASSWORD_ADMIN_ANDA', PASSWORD_DEFAULT), PHP_EOL;"
```

> Simpan hash yang dihasilkan pada `admin_password_hash`. Jangan menaruh password polos, kredensial database, atau konfigurasi rahasia di repositori atau direktori publik.

Variabel lingkungan yang didukung: `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `ADMIN_USERNAME`, dan `ADMIN_PASSWORD_HASH`.

Untuk setiap pengaturan, aplikasi memakai nilai dari file jika tersedia. Jika tidak, aplikasi mencoba variabel lingkungan yang sesuai. Pengaturan database default XAMPP hanya dipakai saat file konfigurasi eksternal tidak ditemukan. Jadi, jika file eksternal sudah ada tetapi nilai database belum diisi di file atau variabel lingkungan, aplikasi tidak akan memakai pengaturan default lokal.

### Hosting cPanel

1. Buat database MySQL dan user database di cPanel. Beri user itu akses ke database.
2. Impor `database/database.sql` ke database tadi.
3. Simpan file konfigurasi di luar `public_html`, pada direktori yang dicari aplikasi. Isi kredensial database dan hash password admin di sana.
4. Unggah proyek ke folder situs dan pastikan ekstensi PHP `mysqli` aktif.
5. Beri PHP izin tulis ke folder unggahan `assets/`.

Nilai pada contoh README dan `portfolio-config.php` hanya contoh. Ganti semuanya dengan kredensial milikmu dan jangan unggah file konfigurasi rahasia ke Git.

## Mengelola konten

Buka `http://localhost/portfolio-iqbal/admin/index.php` di komputer lokal, atau buka `/admin/index.php` di situs yang sudah di-host. Masuk dengan username dan password yang kamu atur di konfigurasi.

Di dashboard, kamu bisa menambah, mengubah, dan menghapus karya galeri serta pencapaian. Gambar harus berformat JPEG, PNG, GIF, atau WebP, dan ukurannya maksimal 5 MB.

Pastikan batas `upload_max_filesize` dan `post_max_size` pada PHP juga cukup besar untuk menerima gambar tersebut. Dashboard menyimpan gambar ke folder `assets/`.

Untuk pencapaian, judul dibatasi 100 karakter dan deskripsi 500 karakter. Login dikunci selama 5 menit setelah 5 kali percobaan gagal. Gunakan HTTPS saat memasang situs ke internet.

## Skema database

`database/database.sql` membuat dua tabel:

- `gallery`: jalur gambar, kategori (`design` atau `photography`), orientasi (`portrait` atau `landscape`), dan sumber edit (`original` atau `ai`).
- `achievement`: jalur gambar, judul, dan deskripsi pencapaian.

Keduanya memakai InnoDB dan `utf8mb4`. Skrip ini tidak mengisi konten awal. Tambahkan data melalui dashboard admin.

## Pemecahan masalah

- **Galeri atau pencapaian tidak muncul:** cek koneksi dan nama database, lalu pastikan `database/database.sql` sudah diimpor.
- **Dashboard gagal terhubung ke database:** cek pengaturan koneksi, akses user database, dan log error PHP.
- **Tidak bisa masuk sebagai admin:** isi `admin_username` dan `admin_password_hash`. Buat hash dengan `password_hash()`.
- **Gambar gagal diunggah:** cek format dan ukuran file, batas `upload_max_filesize` dan `post_max_size`, serta izin tulis folder `assets/`.
- **Font tidak termuat:** situs mengambil font dari Google Fonts, jadi browser perlu terhubung ke internet untuk memuatnya.

## Dokumentasi tambahan

- [Konfigurasi database dan login admin](docs/admin-auth.md)
- [Catatan pemeriksaan desain](docs/design-qa.md)
- [Aturan proyek](docs/agents.md)
