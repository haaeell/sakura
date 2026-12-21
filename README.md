# Klinik Sakura Indramayu

Aplikasi demo lokal Laravel 12, Blade, jQuery dan SQLite. Gunakan data fiktif. Zona waktu Asia/Jakarta.

Untuk instalasi Apache dengan konfigurasi produksi dan akun admin pertama, lihat [PRODUCTION.md](PRODUCTION.md). Langkah demo di bawah ini hanya untuk lingkungan lokal.

## Menjalankan di macOS atau Linux

Pasang PHP 8.2.30 atau versi 8.3/8.4 terbaru dengan PDO SQLite, SQLite3, mbstring, XML, DOM, fileinfo dan ekstensi standar Laravel. Gunakan Composer 2 untuk menginstal ulang dependensi atau menjalankan pengujian jika vendor belum lengkap. Tidak perlu npm.

Dari folder yang berisi artisan, jalankan `bash demo.sh`. Saat pertama dijalankan, skrip menyiapkan .env, kunci aplikasi, database, master contoh, akun demo dan kata sandi bawaan `password`. Buka http://127.0.0.1:8000. Untuk melihat kembali kata sandi lokal, jalankan `grep '^DEMO_PASSWORD=' .env`. Hentikan server dengan Ctrl+C. Menjalankan ulang skrip memakai database yang sama.

Jika inisialisasi berhenti setelah .env dibuat, perbaiki pesan error, pastikan APP_KEY sudah terisi atau jalankan `php artisan key:generate` jika kosong. Jalankan `php artisan migrate --seed` lalu `bash demo.sh`.

## Pembaruan dan akun pribadi

Untuk database lama, buat cadangan SQLite, jalankan `composer install` lalu `php artisan migrate`. Migrasi menambahkan tujuh role awal, mempertahankan ID dan hash sandi, serta membuat username unik dari bagian email sebelum @. Email tetap dapat digunakan untuk masuk. Seeder akses dapat dijalankan ulang dengan `php artisan db:seed --class=AccessSeeder` tanpa mengganti izin yang sudah diedit.

Masuk sebagai Super Admin lalu buka **Manajemen Akses → Pengguna**. Buat akun terpisah untuk setiap petugas, pilih satu atau beberapa role dan berikan sandi sementara minimal 12 karakter. Pengguna wajib menggantinya saat pertama masuk atau setelah reset. Nonaktifkan akun untuk mencabut sesi dan mempertahankan riwayat.

Di **Role & Permission**, duplikat Laboratorium untuk membuat Kepala Laboratorium, lalu sesuaikan izin. Akses tugas memerlukan `patients.view` dan izin lihat divisi seperti `laboratory.view`. Tambahkan izin input, edit, selesai atau revisi sesuai tanggung jawab. Izin semua role aktif digabungkan. Role Super Admin dilindungi dan pengguna tidak dapat mengubah role miliknya sendiri. Periksa perubahan di **Log Aktivitas**.

## Skenario uji

Semua akun demo menggunakan kata sandi lokal yang sama. Gunakan profil browser terpisah atau keluar sebelum pindah akun.

| Akun | Aktivitas |
|---|---|
| admin@sakura.test | Daftarkan pasien baru, pilih MCU, instansi demo, dokter pengirim dan paket MCU Dasar. Centang farmasi jika diperlukan. |
| perawat@sakura.test | Buka pasien, isi riwayat penyakit, fisik serta pemeriksaan dokter. Tanda bintang menunjukkan isian wajib untuk menyelesaikan tugas. |
| lab@sakura.test | Isi hasil sesuai parameter terpilih. Simpan draft atau selesaikan. |
| radiologi@sakura.test | Unggah JPG/PNG dan pilih radiologis. Isi catatan dengan **teks tebal** bila perlu. |
| farmasi@sakura.test | Catat satu pelayanan obat bila diminta dalam kunjungan. |
| dokter@sakura.test | Lihat status, hasil gabungan, foto dan kunjungan lain. Gunakan Cetak / PDF lalu pilih Simpan sebagai PDF. |
| superadmin@sakura.test | Pantau hasil, kelola master dan kelola akun lewat Manajemen Akses. |

Untuk pasien umum, cari pasien lama lalu pilih parameter satuan. Pekerjaan lab dan radiologi mengikuti parameter. Perawat dan farmasi bersifat opsional pada kunjungan umum. Status lengkap mensyaratkan semua tugas yang dibuat telah selesai. Daftar kunjungan dan hasil gabungan diperbarui setiap 15 detik saat tab aktif. Penyimpanan draft dilakukan manual. Pembukaan revisi mempertahankan hasil dan mencatat versi di task_versions.

## Struktur dan verifikasi

- routes/web.php dan app/Http/Controllers/Clinic.php mengatur rute, otorisasi, formulir dan transaksi.
- database/migrations mendefinisikan skema. database/seeders/tests.json berisi 93 parameter awal. Harga satuan awal Rp0. Harga paket hanya contoh.
- resources/views memuat Blade. public/app.css dan public/jquery.js digunakan langsung.
- Jalankan `composer install` lalu `php vendor/bin/phpunit` untuk uji fitur SQLite dalam memori. Gunakan .env lokal dengan APP_KEY dan DEMO_PASSWORD dari skrip.
- Untuk mencoba MySQL, gunakan instalasi terpisah dengan database kosong, sesuaikan DB_* di .env, lalu jalankan migrasi dan seeder lokal. Pengujian di sini menggunakan SQLite.

## Batas demo

Satu foto dan satu laporan radiologi per kunjungan untuk pemeriksaan bertipe foto. Farmasi hanya mendukung satu entri pelayanan. EKG dan audiometri menggunakan catatan bebas. Barcode lab memakai Sample ID per jenis sampel/wadah dan membuka data sampel saat dipindai; belum ada pelacakan tahap pengambilan atau integrasi alat. Tidak ada pengesahan medis, kasir, stok, pelaporan nilai kritis atau interpretasi otomatis. Nilai rujukan belum disahkan. Cetak melalui browser merupakan rekap kerja.

Pada master pemeriksaan, atur divisi (Laboratorium atau Radiologi), jenis sampel/wadah untuk pemeriksaan lab, dan pilihan hasil teks bila diperlukan. Paket mengikuti pemeriksaan di dalamnya. Pendaftaran membuat satu Sample ID untuk setiap jenis sampel/wadah yang diperlukan. Jika perlu tabung tambahan sejenis, buat dari halaman data sampel agar mendapat Sample ID berbeda; cetak ulang label untuk wadah yang sama tetap menggunakan ID lama. Label lama yang memuat nomor pendaftaran perlu dicetak ulang setelah pembaruan ini.

Jangan publikasikan demo ke internet atau gunakan untuk pasien nyata. Sebelum produksi, validasi formulir dan nilai rujukan bersama klinik, pisahkan kredensial setiap petugas, tinjau akses hasil sensitif termasuk admin, audit akses baca dan revisi, siapkan penyimpanan aman, cadangan, retensi serta uji pemulihan. Batas unggahan efektif mengikuti pengaturan PHP dan server. Atur upload_max_filesize minimal 8M dan post_max_size di atas 8M untuk menggunakan batas aplikasi sepenuhnya.

## Dashboard dan antarmuka

Ringkasan menghitung kunjungan, termasuk kunjungan berulang oleh pasien yang sama. Angka dalam pemeriksaan mencakup semua kunjungan yang belum selesai. Untuk petugas divisi, status dan progres hanya menghitung pekerjaan divisi tersebut. Progres isian menghitung kolom wajib yang terisi. Status foto radiologi ditampilkan tersendiri.

Pemilih periode mengatur ringkasan, progres divisi, dan daftar kunjungan. Tab grafik menampilkan jam hari ini, hari pada minggu ini, tanggal pada bulan ini, atau bulan pada tahun ini. Data Pasien menampilkan kunjungan terbaru per pasien yang cocok dengan filter. Gunakan Ctrl+K atau Command+K untuk mencari pasien.

Aset lokal di public/lib mencakup Plus Jakarta Sans (Fontsource 5.3.1), Lucide 0.468.0, ApexCharts 3.54.1 dan SweetAlert2 11.26.28 beserta lisensinya. Token warna, tata letak dan interaksi umum ada di public/app.css dan public/app.js. Grafik dan pemutakhiran dashboard ada di public/dashboard.js dan public/dashboard.css.

## Data demonstrasi dan laporan

Setelah seeder akun dan katalog dijalankan, isi database demo lokal menggunakan `php artisan db:seed --class=DemoSeeder`. Seeder ini terpisah agar instalasi baru dapat dimulai dengan daftar pasien kosong. Seeder menambahkan 128 pasien fiktif dan 611 kunjungan, termasuk kunjungan berulang, hasil contoh, riwayat revisi, dan lampiran radiologi berupa gambar penanda demo. Tanggal dihitung saat pertama dijalankan. Menjalankannya lagi ketika data demo masih tersedia tidak menduplikasi atau menggeser tanggal data.

Masuk sebagai Admin atau Super Admin dan pilih **Manajemen → Laporan**. Rentang awal mencakup tujuh hari terakhir. Ubah rentang tanggal, jenis kunjungan, atau instansi lalu klik **Terapkan**. Klik tanggal di rekap harian untuk melihat kunjungan yang sesuai. CSV dan tampilan cetak mengikuti filter yang sudah diterapkan. Laporan mencakup semua kunjungan yang sesuai, termasuk data demo.

## Verifikasi rujukan laboratorium

Buka **Master Data → Pemeriksaan**, cari nama parameter, lalu pilih **Edit**. Admin atau Super Admin dapat menyimpan nilai per jenis kelamin. Untuk angka, kolom minimum dan maksimum bersifat inklusif. Jika hanya satu batas yang berlaku, pastikan posisi minimum (≥) atau maksimum (≤) benar dan kosongkan kolom lainnya. Jangan menyimpulkan arah batas dari nilai contoh.

Setelah klinik menyetujui rujukan, Super Admin dapat mencatat persetujuan di bagian **Verifikasi rujukan** atau mencabutnya. Nama pengguna dan waktu verifikasi tercatat. Perubahan nama, kategori, tipe hasil, satuan, atau nilai rujukan membatalkan verifikasi untuk pendaftaran berikutnya. Perubahan harga saja mempertahankan verifikasi.

Setiap kunjungan memakai salinan rujukan saat pendaftaran. Rujukan yang belum disahkan tidak ditampilkan pada hasil pasien. Untuk hasil angka terverifikasi, L berarti di bawah batas minimum, N di dalam rentang, dan H di atas batas maksimum. Indikator ini hanya membandingkan angka, tanpa interpretasi atau diagnosis otomatis. Rentang saat ini hanya dibedakan berdasarkan jenis kelamin. Jangan gunakan fitur ini untuk parameter yang memerlukan pemilihan rentang berdasarkan usia atau kriteria lain yang belum tersedia.

## Pembaruan referensi demo

`php artisan db:seed --class=ReferenceSeeder` memuat 28 contoh rujukan dan 4 catatan tentang ambang yang memerlukan konteks. DatabaseSeeder juga menjalankan langkah ini untuk instalasi demo baru. Seeder hanya memperbarui parameter bawaan yang masih sesuai dengan data awal dan belum diverifikasi. Harga serta salinan hasil kunjungan lama dipertahankan. Tautan sumber tersedia di tabel Master Pemeriksaan. Kolesterol total, LDL, glukosa 2 jam PP, dan glukosa sewaktu tidak memperoleh batas otomatis dari catatan tersebut.

Pada halaman Pendaftaran, pilih pasien lama secara eksplisit dari hasil pencarian nama, NIK, atau RM. Pilihan layanan tetap tersedia ketika berpindah antara pasien lama dan baru. Untuk layanan Umum, klik tanda × di ringkasan untuk menghapus satu pilihan. Untuk MCU, isi instansi, dokter pengirim, dan paket.
