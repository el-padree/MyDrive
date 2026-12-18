# Private Cloud Gallery & Drive

Aplikasi single-owner berbasis Laravel 12, Livewire 3, Tailwind CSS, dan Alpine.js. File asli dan thumbnail disimpan di `storage/app/private/drive`; jangan arahkan Nginx ke direktori tersebut.

## Persyaratan

- PHP 8.2+ (direkomendasikan PHP 8.4) dengan `fileinfo`, `gd` (JPEG/PNG/WebP), `pdo_sqlite` atau `pdo_mysql`, `zip`, `mbstring`, `openssl`.
- Composer 2, Node.js 20+, npm.
- Nginx dan direktori `storage` yang writable oleh user PHP-FPM.

## Menyiapkan aplikasi

Workspace ini belum memiliki `composer.lock` dan `package-lock.json` karena Composer dan npm tidak tersedia saat scaffold dibuat. Buat lockfile dalam lingkungan pengembangan yang sesuai, tinjau, lalu commit sebelum deployment produksi:

```sh
composer update
npm install
npm run build
```

Setelah lockfile tersedia, gunakan `composer install --no-dev --optimize-autoloader` dan `npm ci` untuk deployment yang dapat direproduksi. Untuk pengembangan/test, pasang dependency dev dengan `composer install` (tanpa `--no-dev`) lalu jalankan `php artisan test`.

Salin `.env.example` ke `.env`, lalu jalankan `php artisan key:generate`. Login pemilik menggunakan `OWNER_EMAIL` dan `OWNER_PASSWORD`; sesi disimpan persisten dengan masa simpan panjang dan berakhir saat logout atau jika cookie/perangkat dibersihkan.

Isi `OWNER_NAME`, `OWNER_EMAIL`, dan `OWNER_PASSWORD` di `.env` dengan kredensial kuat sebelum menjalankan `php artisan db:seed`. Jangan commit `.env`.

Migrasi berikutnya menghapus kolom username yang sempat ditambahkan; email yang sudah ada tetap dipertahankan. Kolom email dibiarkan nullable agar data tidak hilang; jika akun tidak memiliki email, atur `OWNER_EMAIL` dan jalankan ulang seeder.

Untuk SQLite, buat file database lalu beri hak akses kepada user PHP-FPM:

```sh
install -m 660 /dev/null database/database.sqlite
chown www-data:www-data database database/database.sqlite
php artisan migrate --force
php artisan db:seed --force
```

Untuk MySQL, atur `DB_CONNECTION=mysql` serta kredensial database sebelum migrasi. Setelah konfigurasi produksi final, jalankan `php artisan config:cache` dan `php artisan route:cache`.

Pastikan direktori penyimpanan privat tersedia dan tidak dipetakan sebagai alias Nginx:

```sh
install -d -m 750 storage/app/private/drive
chown -R www-data:www-data storage bootstrap/cache
```

Hanya `public/` menjadi document root Nginx. Pakai HTTPS, batasi akses server ke `storage`, matikan `APP_DEBUG`, dan batasi `client_max_body_size` sesuai kebutuhan.

## Batas upload foto/video besar

Aplikasi mengizinkan maksimal 50 file per batch, masing-masing 512000 KiB (500 MiB). Nilai ini perlu sejalan pada seluruh lapisan:

- PHP-FPM `php.ini`: `upload_max_filesize=500M`, `post_max_size=520M`, `max_file_uploads=50`, `max_execution_time=300`, `max_input_time=300`, dan `memory_limit` disesuaikan dengan ukuran thumbnail serta RAM server. Restart PHP-FPM setelah perubahan.
- `config/livewire.php`: `temporary_file_upload.rules` memakai `max:512000` KiB dan `max_upload_time` perlu disesuaikan (satuan menit) untuk koneksi lambat.
- Nginx: `client_max_body_size 520M;` pada server/location yang melayani aplikasi, dan `fastcgi_read_timeout` cukup untuk upload lambat.
- Pastikan ruang disk cukup untuk temporary upload, original, thumbnail, serta arsip ZIP sementara. Bersihkan file Livewire temporary dan arsip ZIP yatim secara berkala.

Server low-resource sebaiknya gunakan ukuran maksimal yang lebih rendah bila RAM/disk terbatas. Thumbnail menolak gambar lebih dari 40 megapiksel; GD membutuhkan RAM tambahan saat decoding gambar.

## Catatan operasional

- File besar disalurkan melalui PHP-FPM untuk memastikan autentikasi dan scope; konfigurasi Nginx perlu memberi timeout yang cukup.
- Link dengan password menggunakan hash aplikasi dan sesi pengunjung. Cabut link dengan menghapusnya di modal berbagi.
- `disk_free_space`/`disk_total_space` melaporkan filesystem yang menampung `storage`, bukan kuota per user.
- Uji migrasi, seeder, upload GD, download, share scope, serta penghapusan di staging sebelum membuka aplikasi ke internet.
- `SESSION_SECURE_COOKIE=true` cocok untuk HTTPS produksi. Ubah ke `false` hanya untuk pengembangan lokal via HTTP.
