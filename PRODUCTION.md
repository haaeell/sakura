# Deployment produksi (Apache)

## Persyaratan

- PHP 8.2 atau lebih baru, Composer 2, ekstensi PHP Laravel, dan MySQL/MariaDB.
- Apache 2.4 dengan `mod_rewrite`, `AllowOverride All`, serta PHP handler aktif.
- HTTPS dan domain publik. `APP_URL` harus sama dengan alamat situs, termasuk `https://`.
- Akses tulis untuk proses PHP pada `storage/` dan `bootstrap/cache/`. Folder lain cukup dapat dibaca.

Jika panel hosting mengizinkan, arahkan **DocumentRoot ke `public/`**. Jika DocumentRoot harus berupa folder proyek terluar, gunakan `index.php` dan `.htaccess` di folder terluar. Aturan tersebut hanya melayani aset dari `public/` dan menolak akses langsung ke source, `.env`, `vendor/`, dan `storage/`. Jangan menghapus `.htaccess` ketika DocumentRoot mengarah ke folder terluar.

## Instalasi baru

Jalankan perintah dari folder yang berisi `artisan`. Jangan menyalin database lokal atau menjalankan `demo.sh` maupun `DatabaseSeeder` pada server produksi.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
cp .env.production.example .env
php artisan key:generate --force
```

Isi `.env` dengan domain, koneksi database, dan pengaturan email yang benar. Jangan simpan `.env` di Git. Ubah `MAIL_MAILER=log` menjadi pengiriman email yang dikonfigurasi jika nanti aplikasi mengirim email. Setelah database kosong tersedia:

```sh
php artisan optimize:clear
php artisan migrate --force
php artisan sakura:init-admin
php artisan optimize
```

Perintah `sakura:init-admin` hanya bekerja ketika belum ada pengguna. Kata sandi dimasukkan melalui prompt tersembunyi dan tidak ditulis ke shell history. Perintah ini membuat role serta satu akun Super Admin tanpa akun atau pasien demo. Katalog dan nilai rujukan medis harus diisi dan disahkan oleh klinik sebelum dipakai.

## Pembaruan

Cadangkan database dan berkas privat sebelum pembaruan. Jalankan instalasi dependensi, migrasi, lalu bangun ulang cache setelah kode dan `.env` terbaru terpasang:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan optimize:clear
php artisan migrate --force
php artisan optimize
```

Periksa `/up`, `/login`, aset `/app.css`, gambar `/whatsapp-preview.png`, dan halaman yang tidak ada (404). Permintaan langsung ke `/.env`, `/vendor/`, dan `/storage/` harus ditolak. Uji login dengan akun yang Anda buat. Untuk hosting di belakang reverse proxy, pastikan server meneruskan host dan skema HTTPS dengan benar agar tautan serta gambar preview WhatsApp memakai URL publik.

Ini menyiapkan aplikasi untuk deployment, bukan pengesahan penggunaan data pasien nyata. Validasi klinis, kebijakan akses dan retensi, cadangan serta uji pemulihan tetap diperlukan sebelum operasional.
