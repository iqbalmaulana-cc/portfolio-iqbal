# Konfigurasi Login Admin

Login admin membaca `ADMIN_USERNAME` dan `ADMIN_PASSWORD_HASH` dari environment. Buat hash password dengan PHP:

```powershell
& 'C:\xampp\php\php.exe' -r "echo password_hash('password-anda', PASSWORD_DEFAULT), PHP_EOL;"
```

Di konfigurasi Apache XAMPP, atur variabel tersebut dalam blok `<Directory>` untuk situs ini. Gunakan hash yang dihasilkan oleh perintah PHP, jangan menaruh password polos di konfigurasi:

```apache
<IfModule env_module>
    <Directory "C:/xampp/htdocs/portfolio-iqbal">
        SetEnv ADMIN_USERNAME "imaulanaalfiqi@gmail.com"
        SetEnv ADMIN_PASSWORD_HASH "hash-yang-dihasilkan"
    </Directory>
</IfModule>
```

Restart Apache setelah mengubah konfigurasi. Jangan menyimpan password atau hash kredensial di repository. Jika salah satu variabel tidak tersedia atau hash tidak valid, aplikasi menolak login.
