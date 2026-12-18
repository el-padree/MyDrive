# Changelog

Semua perubahan produk dicatat di sini. Tambahkan entri untuk setiap perubahan pada kode, konfigurasi, atau dokumentasi produk.

## Unreleased — 2026-12-05

### Added
- Tes regresi memastikan jumlah query folder pada breadcrumb Explorer tetap konstan untuk folder bertingkat.

### Changed
- Render Explorer menghindari validasi folder berulang dan query parent breadcrumb per tingkat folder.
- Perhitungan kapasitas filesystem pada sidebar di-cache selama 15 detik.
- Host MySQL lokal di `.env` menggunakan `127.0.0.1` untuk menghindari resolusi nama `localhost`.
- Tampilan grid Explorer dapat diatur ke 3, 4, atau 5 kolom; pilihan yang sama berlaku untuk file dan folder.

### Performance diagnostics
- Pengukuran browser lokal pada 5 request hangat mencatat median GET `/drive` sekitar 505 ms; alur `/` ke `/drive` sekitar 627 ms. Aset CSS/JS masing-masing selesai sekitar 9–10 ms.
- `Server-Timing` sementara menunjukkan median waktu route sekitar 197 ms, pipeline `web` sekitar 260 ms, dan query database sekitar 10 ms untuk 5 query. Perhitungan data Explorer sekitar 20–40 ms; render view sekitar 165–216 ms. Probe profiling telah dihapus.
- Pemeriksaan kapasitas disk sekitar 1–17 ms, sehingga bukan penyebab jeda 1 detik yang konsisten.
- OPcache lokal XAMPP tetap memvalidasi timestamp, tetapi `opcache.revalidate_freq` diubah dari `0` ke `2` detik agar tidak memeriksa setiap file pada setiap request. Apache perlu direstart agar konfigurasi baru aktif.
- Request pertama setelah rebuild cache sempat memiliki outlier 4–8 detik, sementara request hangat kembali ke kisaran 0,45–0,68 detik. Outlier cold-start belum teratribusi dan tidak diklaim selesai.

## Unreleased — 2026-11-30

### Added
- Dependensi Blade Icons dan Heroicons; ikon antarmuka menggunakan komponen Blade.
- Menu aksi tiga titik dengan ikon dan label untuk item Drive serta item Sampah.
- Komponen modal bersama untuk dialog konfirmasi dan form, serta komponen toast notifikasi.

### Changed
- Tampilan kotak/daftar kini berlaku untuk folder; mode kotak menampilkan kartu folder persegi.
- Preferensi tema disinkronkan kembali setelah navigasi folder Livewire.
- Sidebar dan header Explorer dipisahkan ke partial layout tersendiri.
- Sidebar tetap terlihat saat menggulir; header Explorer menempel di bagian atas halaman.
- Konfirmasi penghapusan, pengosongan Sampah, dan pencabutan link memakai modal aplikasi, bukan dialog browser.
- Login selalu mengaktifkan remember-me, dengan masa simpan sesi dan cookie default 10 tahun; logout tetap menghapus sesi.
- Login, seeder, dan tampilan pemilik menggunakan email sebagai identitas akun.

### Reverted
- Perubahan autentikasi berbasis username dibatalkan; migrasi pemulihan menghapus kolom username sementara tanpa menghapus email yang tersimpan.

## Unreleased — 2026-11-29

### Added
- Scaffold Laravel 12, Livewire 3, Tailwind, konfigurasi SQLite/MySQL, dan seeder pemilik tunggal.
- Autentikasi sesi dengan throttle login; tidak ada endpoint registrasi.
- Model, relasi Eloquent, dan migration untuk pengguna, folder, file, dan link berbagi.
- Penyimpanan privat UUID, thumbnail GD, galeri Livewire, pencarian, folder, favorit, unggah multi-file, dan tampilan kapasitas disk.
- Lightbox Alpine dengan navigasi, zoom/pan, tema gelap, download, dan UI berbagi.
- Sampah, restore, penghapusan permanen, serta arsip folder.
- Halaman share publik dengan password/expiry dan pemeriksaan scope untuk semua aset.
- PRD dan panduan awal batas upload produksi.

### Notes
- Composer, npm, PowerShell, dan PHPUnit tidak tersedia di lingkungan authoring. Dependency lockfile belum digenerate; buat dan commit keduanya, lalu jalankan test/build sebelum deployment.
