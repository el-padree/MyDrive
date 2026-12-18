# Panduan Workflow — Private Cloud Drive

Dokumen ini menjelaskan bagaimana aplikasi berjalan dari sisi kode, bukan cuma daftar fitur. Tujuannya supaya kamu bisa menelusuri sendiri alur **request → validasi → database/storage → response/UI**, dan paham kenapa tiap lapisan dipakai.

> **Catatan arsitektur:** aplikasi ini tidak memakai MVC “murni” untuk setiap halaman. Route Laravel mengarahkan banyak halaman ke komponen Livewire. Komponen Livewire menangani state dan aksi halaman (peran mirip controller), Blade menampilkan UI, Eloquent Model mewakili data, sedangkan Service menangani operasi file yang cukup kompleks. Ini pola Laravel + Livewire yang praktis untuk UI interaktif.

## 1. Gambaran besar arsitektur

```text
Browser
  ├─ HTTP route (routes/web.php)
  │    ├─ Controller: login / kirim file / download
  │    └─ Livewire component: Explorer / Trash / PublicShare
  ├─ Livewire request (klik, submit, pencarian)
  │    └─ Component memvalidasi, memeriksa pemilik, memanggil Model/Service
  ├─ Eloquent Model ↔ Database
  ├─ FileStorageService ↔ storage/app/private/drive
  └─ Blade view → HTML, Livewire + Alpine.js → interaksi browser
```

### Peran tiap bagian

| Lapisan | Tugas | Contoh |
|---|---|---|
| **Route** | Menentukan URL, nama route, dan middleware akses. | `routes/web.php` |
| **Controller** | Menangani request HTTP yang langsung mengirim response, khususnya stream/download file. | `PrivateFileController`, `PublicShareAssetController` |
| **Livewire component** | Mengelola state halaman dan aksi interaktif yang dipanggil dari Blade. Setiap aksi tetap harus memeriksa otorisasi di server. | `Explorer`, `UploadModal`, `Trash`, `ShareModal`, `PublicShare` |
| **Blade view** | Membuat HTML dari state/data yang disediakan component; `wire:click`, `wire:model`, dan `wire:submit` menghubungkan UI ke Livewire. | `resources/views/livewire/` |
| **Model (Eloquent)** | Memetakan tabel, relasi, casts, query scope, dan soft delete. | `DriveFile`, `Folder`, `ShareLink`, `User` |
| **Service** | Mengumpulkan operasi domain/file yang digunakan oleh beberapa halaman atau controller. | `FileStorageService`, `ThumbnailService` |
| **Migration** | Menyimpan definisi struktur database yang bisa dibuat ulang secara konsisten. | `database/migrations/` |

Kalau terbiasa dengan MVC, anggap **Livewire Component sebagai gabungan controller halaman + state UI**, bukan sebagai Model atau View. Blade tetap View; database dan aturan relasi tetap di Model; kerja file fisik dipisahkan ke Service agar controller/component tidak perlu mengulang detail disk, thumbnail, ZIP, dan validasi path.

## 2. Peta file untuk mulai membaca

- `routes/web.php` — daftar URL dan pembagian route privat/publik.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php` — login/logout.
- `app/Livewire/Explorer.php` dan `resources/views/livewire/explorer.blade.php` — halaman utama, folder, pencarian, favorit, aksi file, dan galeri.
- `app/Livewire/UploadModal.php` dan `resources/views/livewire/upload-modal.blade.php` — validasi dan penyimpanan upload.
- `app/Services/FileStorageService.php` — penyimpanan asli, penghapusan fisik, pohon folder, kapasitas disk, dan arsip ZIP.
- `app/Services/ThumbnailService.php` — resize thumbnail dengan GD.
- `app/Http/Controllers/PrivateFileController.php` — kirim file privat setelah pemeriksaan pemilik.
- `app/Livewire/Trash.php` dan `resources/views/livewire/trash.blade.php` — pulihkan/hapus permanen.
- `app/Livewire/ShareModal.php`, `app/Livewire/PublicShare.php`, dan `app/Http/Controllers/PublicShareAssetController.php` — buat dan gunakan share link.
- `app/Models/` dan `database/migrations/` — data, relasi, dan skema.
- `tests/Feature/PrivateDriveAccessTest.php` — contoh pengujian akses privat, login, folder, dan scope share.

## 3. Data: database bukan tempat menyimpan isi file

Isi file berada di filesystem privat; database menyimpan **metadata dan alamat relatifnya**. Pemisahan ini cocok untuk file besar: DB tidak perlu menampung blob berukuran ratusan MB dan file dapat dialirkan dari disk saat diminta.

### Tabel dan relasi utama

- `users`: pemilik akun. `User` berelasi `hasMany` dengan folder, file, dan share link.
- `folders`: `user_id` pemilik, `parent_id` untuk struktur bertingkat, nama, favorit, timestamps, dan `deleted_at`.
- `files`: `user_id`, opsional `folder_id`, nama asli, nama/path simpan, MIME/media type, metadata dimensi/ukuran, favorit, timestamps, dan `deleted_at`.
- `share_links`: pemilik link, salah satu target `file_id` atau `folder_id`, token, password opsional, waktu kedaluwarsa, dan penghitung download.

Foreign key mengikat data ke pemilik/parent dan mengatur cascade saat baris induk **benar-benar dihapus**. Index gabungan seperti `(user_id, folder_id, deleted_at)` membantu query yang sering memfilter berdasarkan pemilik, lokasi, dan status Sampah.

`DriveFile` memakai nama tabel eksplisit `files`, karena nama class-nya bukan bentuk plural standar tabel tersebut. `Folder` dan `DriveFile` punya `SoftDeletes`; `ShareLink` tidak. Relasi folder/parent pada Model memakai `withTrashed()` agar hubungan lama masih dapat dibaca untuk breadcrumb, pemulihan, atau pemeriksaan keadaan terhapus.

> Database tidak memiliki constraint yang memastikan tepat satu dari `file_id`/`folder_id` terisi pada share link. Kode memvalidasi bentuk ini saat membuka link/modal. `ShareModal::createLink()` juga mengisi hanya satu target berdasarkan pilihan UI.

## 4. Login dan perlindungan area privat

### Alur login

1. `GET /login` masuk ke route `guest`, lalu `AuthenticatedSessionController::create()` menampilkan `auth/login.blade.php`.
2. Form mengirim `POST /login` dengan CSRF token. Route memakai middleware `throttle:login` untuk membatasi percobaan login.
3. `AuthenticatedSessionController::store()` validasi email dan password, atur durasi remember dari `session.lifetime`, lalu memanggil `Auth::attempt()`.
4. Laravel membandingkan password dengan hash tersimpan. Kalau tidak cocok, controller mengembalikan error validasi; kalau cocok, session ID diregenerasi untuk mengurangi risiko session fixation.
5. Pengguna diarahkan ke URL tujuan yang diminta sebelumnya atau ke halaman Drive.
6. `POST /logout` menjalankan `Auth::logout()`, meng-invalidasi session, meregenerasi CSRF token, lalu kembali ke login.

`User` meng-cast `password` sebagai `hashed`, sehingga saat password ditulis melalui Eloquent password otomatis di-hash. `DatabaseSeeder` membaca `OWNER_EMAIL`, `OWNER_PASSWORD`, dan opsional `OWNER_NAME`; seeder menolak berjalan bila email/password pemilik belum diatur. Ini cocok untuk aplikasi **single-owner**: tidak ada alur registrasi publik di route saat ini.

### Di mana akses diperiksa?

- Route Drive, Sampah, logout, dan endpoint file berada di grup middleware `auth`.
- Route publik share sengaja tidak memakai `auth`; aksesnya ditentukan oleh token, status link, session akses, dan scope target.
- Aksi Livewire seperti rename/delete/move tidak bergantung hanya pada tombol yang disembunyikan UI. Component mencari record dengan `ownedBy(Auth::user())` (atau membatasi `user_id` langsung), sehingga ID dari browser tidak cukup untuk mengakses data pemilik lain.
- Endpoint file privat memeriksa pemilik dan status soft-delete sebelum membentuk response.

Perbedaan penting: middleware mengunci **route**, sedangkan query ownership mengunci **record**. Dua-duanya dibutuhkan. Route auth saja tidak otomatis menjamin bahwa ID yang dikirim user adalah miliknya.

## 5. Drive: tampilkan, cari, dan atur item

### Memuat halaman

`GET /drive/{folder?}` mengarah ke `Explorer`. `mount()` menyimpan ID folder dari URL. `render()` menentukan user dari session login, memvalidasi folder aktif lewat `currentFolder()`, lalu menyusun query file dan folder berdasarkan section:

- `gallery`: isi folder yang aktif; jika tidak memilih folder, isi root (`folder_id IS NULL`).
- `folders`: hanya daftar folder, query file dibuat kosong.
- `starred`: file/folder favorit di seluruh Drive.
- Pencarian file memakai nama asli; pencarian folder memakai nama folder.
- File dipaginasi 48 per halaman; folder ditampilkan menurut nama.

UI pada `explorer.blade.php` merender hasil, checkbox pilihan, modal, dan lightbox. `wire:model` menyinkronkan input dengan property component; `wire:click`/event browser memanggil method component. Alpine.js menangani perilaku browser lokal seperti lightbox, zoom, drag-and-drop, dan buka/tutup modal.

### Operasi item

- **Buat folder:** validasi nama (panjang dan karakter path/kontrol), cek folder parent aktif milik user, lalu create record.
- **Rename:** cari folder/file melalui scope pemilik; folder hanya mengganti `name`, file hanya mengganti `original_name`. Nama file yang terlihat tidak mengubah UUID/path file fisik.
- **Favorit:** toggle `is_starred`.
- **Pindah file:** perbarui `folder_id`; `null` berarti root. Tujuan folder dicari melalui scope pemilik.
- **Pindah folder:** perbarui `parent_id`. Sebelum update, service mengambil semua ID subtree dan mencegah folder dipindah ke dalam dirinya sendiri/keturunannya (akan membentuk siklus).
- **Download folder:** controller membuat ZIP sementara melalui Service dan menghapus arsip itu setelah response dikirim.
- **Breadcrumb:** menyusun ancestor agar user tahu posisi dalam pohon folder; data folder dimuat sekaligus untuk menghindari query berulang satu kali per parent.

Pemisahan nama asli dan nama simpan adalah keputusan penting: file disk memakai UUID acak, bukan nama kiriman pengguna. Nama pengguna tetap metadata di database. Jadi dua file bernama sama tidak saling menimpa dan rename tidak memindahkan isi file.

## 6. Upload dan penyimpanan file

Alur upload melewati dua tahap:

1. **Upload sementara oleh Livewire.** Browser memilih/menjatuhkan file; Livewire mengirimnya ke penyimpanan temporary dan memberi progress. Ini belum berarti file sudah menjadi file Drive permanen.
2. **Simpan final.** Tombol Simpan memanggil `UploadModal::save()`, yang memvalidasi 1–50 file dan batas 512000 KiB per file, memastikan folder tujuan adalah folder milik pemilik, lalu memanggil `FileStorageService::store()` untuk setiap upload.

`FileStorageService::store()` secara ringkas:

1. Pastikan folder tujuan valid dan belum dihapus.
2. Baca MIME dari file upload, buat UUID untuk nama simpan, lalu taruh file di disk `private`, pada direktori `users/{userId}/`.
3. Tentukan media type (`image`, `video`, `document`, atau `other`). Untuk JPEG/PNG/WebP buat thumbnail dan simpan dimensi gambar.
4. Bersihkan nama asli dari separator path dan karakter kontrol; batasi panjangnya.
5. Buat row `files` di dalam transaksi database, termasuk path relatif, MIME, media type, ukuran, dan metadata.
6. Jika proses setelah penyimpanan gagal, hapus file asli/thumbnail yang sempat dibuat lalu lempar error lagi. Ini mencegah file yatim ketika pembuatan metadata gagal.

Penyimpanan memakai disk `private` dari `config/filesystems.php`, yang root-nya `storage/app/private/drive` dan `serve` nonaktif. File **tidak** disajikan sebagai URL statis dari `public/`; controller lebih dulu mengotorisasi request baru mengirim kontennya. Jangan jadikan direktori private sebagai document root atau alias web server.

### Thumbnail

`ThumbnailService` membaca ukuran/type gambar memakai GD, menolak dimensi invalid atau di atas 40 megapiksel, memperkirakan kebutuhan memory, lalu resize agar sisi terpanjang maksimal 450 px. Thumbnail disimpan sebagai WebP jika dukungan tersedia, selain itu JPEG. File asli tidak diganti thumbnail: thumbnail hanya untuk tampilan grid yang lebih ringan.

Batas PHP, Livewire, dan Nginx harus konsisten untuk upload besar. Batas aplikasi adalah 50 file × 512000 KiB tiap file; lihat catatan operasional di `README.md` sebelum deployment. Batas upload bukan kuota user: tampilan kapasitas disk membaca filesystem tempat storage berada.

## 7. Akses konten, preview, dan download privat

Route privat `/files/{file}/content`, `/thumbnail`, dan `/download` ditangani `PrivateFileController`. Controller memeriksa `user_id` sama dengan user login dan record tidak soft-deleted; jika gagal, respons 404 (bukan membuka keberadaan file ke user lain). Setelah itu `absolutePath()` memvalidasi pola path, memastikan prefix pemilik, meresolusi real path, dan memastikan file masih berada di root storage privat.

Response konten memakai MIME yang tercatat untuk image/video, tipe generik untuk jenis lainnya, header `X-Content-Type-Options: nosniff`, serta cache privat. Download menggunakan nama asli sebagai nama file yang diterima browser, bukan nama UUID disk. Route thumbnail juga mensyaratkan `thumbnail_path`.

Mengapa PHP yang menyalurkan file? Karena pemeriksaan login dan kepemilikan harus terjadi sebelum isi file dikirim. Konsekuensinya, file besar memakai resource PHP-FPM dan web server perlu timeout yang sesuai.

## 8. Soft delete, Sampah, dan penghapusan permanen

Model `Folder` dan `DriveFile` menggunakan trait Laravel `SoftDeletes`. Memanggil `delete()` pada model hanya mengisi `deleted_at`; isi fisik file tetap ada. Query Eloquent normal otomatis menyembunyikan record yang sudah dihapus.

### Pindahkan ke Sampah

- Hapus file: `Explorer::deleteFile()` memanggil `delete()` pada record.
- Hapus folder: `Explorer::deleteFolder()` mengambil ID seluruh subtree memakai `folderTreeIds()`, lalu menandai file dan folder pada subtree sebagai terhapus di transaksi DB.
- Hapus pilihan menjalankan aksi soft-delete untuk file/folder terpilih.

### Pulihkan

- File: query `onlyTrashed()` dibatasi pemilik, lalu `restore()`.
- Folder: Service mengumpulkan subtree termasuk record terhapus; transaksi memulihkan folder-folder tersebut dan file dalam subtree. Ini penting agar memulihkan induk tidak meninggalkan anak/file tetap di Sampah.

### Hapus permanen

Penghapusan permanen menghapus file asli dan thumbnail dari disk, lalu menjalankan `forceDelete()` pada record. Folder permanen juga menghapus file di subtree beserta record folder. Aksi ini tidak bisa dipulihkan.

Pemisahan soft delete dan permanent delete memberi ruang salah klik untuk dipulihkan, tetapi tetap menyediakan cara membebaskan disk. Hati-hati saat mengubah aturan cascade: foreign key cascade berlaku pada penghapusan row sungguhan, bukan berarti file fisik ikut terhapus otomatis. Penghapusan fisik sengaja dikerjakan Service.

## 9. Share link: token, password, expiry, dan scope

### Membuat dan mencabut link

1. `Explorer` memastikan file/folder yang dipilih milik user, lalu mengirim event `open-share-modal`.
2. `ShareModal::showShareModal()` memastikan tepat satu target dipilih dan memverifikasi ownership lagi.
3. `createLink()` memvalidasi password opsional (minimal 8 karakter) dan expiry opsional (harus di masa depan), membuat token acak 64 karakter, lalu menyimpan `ShareLink`.
4. Password di-cast sebagai `hashed`, jadi tidak disimpan sebagai teks biasa. Token adalah rahasia bearer: siapa pun yang memilikinya dapat mencoba membuka link.
5. `revoke()` hanya mencari link yang `user_id`-nya sama dengan pemilik login, kemudian menghapus row; link yang sudah dicabut tak lagi dapat ditemukan.

### Pengunjung membuka link

1. `GET /s/{token}` menerima token dengan pola karakter dan panjang yang dibatasi di route, lalu membuat `PublicShare`.
2. `link()` mencari token dan memastikan belum kedaluwarsa, target link konsisten (tepat file **atau** folder), serta target tidak soft-deleted.
3. Tanpa password, halaman menandai token sudah diizinkan dalam session pengunjung. Dengan password, pengunjung mengirim password; `unlock()` membandingkannya dengan hash.
4. Percobaan password dibatasi RateLimiter berdasarkan token + alamat IP (maksimal lima percobaan sebelum jeda satu menit). Setelah cocok, izin dicatat dalam session, jadi navigasi berikutnya tidak meminta password lagi selama session itu berlaku.
5. Link file menampilkan file tersebut. Link folder menghitung ID folder dalam subtree dan hanya menampilkan file yang parent folder-nya masuk scope itu.
6. Endpoint konten/thumbnail/download publik masuk ke `PublicShareAssetController::authorizedLink()`. Setiap request aset mengulang cek link valid, session akses, pemilik file, status file, dan apakah file termasuk target file atau subtree folder. Tidak cukup hanya tahu URL file.
7. Download publik menambah `download_count`; membuka preview atau thumbnail tidak menambah penghitung tersebut.

Kenapa endpoint aset juga memeriksa token? Karena URL file yang terlihat di halaman share tidak boleh berubah menjadi URL tanpa otorisasi. Validasi scope server mencegah menebak ID file lain di luar folder yang dibagikan.

## 10. Konvensi error dan status

Kode memakai validasi Laravel untuk input form dan `abort_unless`/`findOrFail` untuk akses yang tidak sah atau record tidak ada. Pada route file, respons 404 sengaja dipakai untuk banyak kasus tidak berhak agar tidak membocorkan apakah ID file ada. Password share salah ditampilkan sebagai error form; link password-protected yang belum dibuka mengembalikan 403 pada endpoint aset. Kegagalan operasi file di Service melempar exception, bukan berpura-pura berhasil.

## 11. Cara menelusuri satu alur sendiri

Gunakan urutan ini setiap kali belajar fitur baru atau debugging:

1. Cari URL/route di `routes/web.php`.
2. Ikuti class dan method yang dituju.
3. Untuk UI Livewire, cari method yang dipanggil `wire:*` atau event browser di Blade.
4. Baca validasi dan query ownership sebelum menilai apakah aksi aman.
5. Ikuti perubahan Model/DB atau pemanggilan Service.
6. Untuk file, ikuti relative path dari DB sampai `absolutePath()`/Storage.
7. Cari test terkait di `tests/Feature/`; test adalah contoh perilaku yang diharapkan.

Contoh trace: **klik Unduh pada share link** → link pada `public-share.blade.php` → named route `shares.files.download` → `PublicShareAssetController::download()` → `authorizedLink()` memvalidasi scope dan session → `FileStorageService::absolutePath()` memverifikasi lokasi file → Laravel mengirim download → penghitung download bertambah.

## 12. Pengujian dan batasan yang perlu diingat

`PrivateDriveAccessTest` menunjukkan beberapa kontrak penting: endpoint privat meminta login, login berhasil membuat remember token, breadcrumb nested tidak melakukan query per parent, jumlah kolom grid dibatasi, dan share folder tidak bisa mengunduh file dari luar subtree. Saat mengubah fitur, tambahkan/perbarui test untuk perilaku yang berubah, terutama:

- ownership dan akses lintas user;
- pemulihan/hapus permanen serta file fisik;
- scope dan kedaluwarsa/password share;
- kasus input invalid dan upload gagal di tengah proses.

Hal yang tidak dilakukan kode saat ini: tidak ada registrasi publik, tidak ada kuota per user, dan tidak ada pemindahan isi file fisik saat rename/move folder (hanya metadata lokasi berubah). Perlu dibedakan juga: `diskCapacity()` menunjukkan kapasitas seluruh filesystem, bukan jumlah byte yang dimiliki akun.