# Product Requirements Document

## Private Cloud Gallery & Drive

### Tujuan
Menyediakan galeri foto dan drive pribadi yang ringan untuk satu pemilik, dengan akses file privat dan link berbagi yang dibatasi pada satu file atau satu pohon folder.

### Pengguna dan akses
- Hanya pemilik yang dapat masuk menggunakan email dan kata sandi melalui sesi Laravel; tidak ada pendaftaran publik.
- Sesi login bersifat persisten dengan masa simpan panjang, tetap tersimpan saat browser ditutup, dan berakhir saat pemilik logout. Penghapusan cookie atau data browser oleh pengguna/peramban tetap dapat meminta login ulang.
- Link berbagi memiliki token acak, dapat dilindungi kata sandi, dan dapat kedaluwarsa.
- Link file hanya mengakses file itu sendiri. Link folder hanya mengakses file aktif pada folder tersebut dan turunannya.

### Kemampuan produk
- Galeri grid/daftar, folder bertingkat, pencarian, favorit, breadcrumb, sampah, upload multi-file, unduh file dan arsip folder.
- Kepadatan grid galeri dapat diatur ke 3, 4, atau 5 kolom; pilihan diterapkan konsisten pada file dan folder, dengan layout responsif di layar kecil.
- Ikon UI menggunakan Blade Icons dengan Heroicons; aksi item dikelompokkan di menu tiga titik berlabel.
- Explorer memisahkan sidebar dan header sebagai partial layout. Dialog form, konfirmasi tindakan, dan toast menggunakan komponen UI yang dapat dipakai ulang; tindakan destruktif meminta konfirmasi melalui modal aplikasi.
- Sidebar Explorer tetap terlihat saat halaman digulir, sementara header Explorer menempel di bagian atas konten.
- Folder mendukung tampilan daftar atau kartu kotak/persegi, mengikuti opsi tampilan file.
- Preferensi tema terang/gelap tetap konsisten saat menavigasi folder menggunakan Livewire.
- Lightbox foto/video dengan navigasi keyboard, zoom, pan, informasi ukuran/dimensi/tanggal, serta tema gelap.
- Thumbnail gambar JPEG/PNG/WebP berlebar maksimum 450 px, dihasilkan GD.
- Tampilan kapasitas filesystem pada partisi penyimpanan Laravel.
- Breadcrumb folder bertingkat tidak menjalankan query database terpisah untuk setiap tingkat; data folder yang sudah diambil digunakan kembali.
- Pengukuran kapasitas filesystem di-cache hingga 15 detik agar tidak mengulang pemeriksaan disk pada setiap render Explorer.

### Pengukuran performa lokal
- Verifikasi `/drive` dilakukan melalui HTTP/browser dan memisahkan redirect, respons route, query database, serta pemuatan aset; gunakan sedikitnya lima request hangat dan laporkan median.
- Pengamatan lokal 2026-12-05: median GET `/drive` sekitar 505 ms, waktu route sekitar 197 ms, query sekitar 10 ms untuk 5 query, dan aset CSS/JS sekitar 9–10 ms. Ini diagnostik lokal, bukan SLA produk.
- Outlier cold-start 4–8 detik setelah rebuild cache masih perlu investigasi terpisah; optimasi belum dinyatakan menyelesaikan cold-start tersebut.

### Batas keamanan
- File asli dan thumbnail tinggal di `storage/app/private/drive`, di luar webroot.
- File hanya disalurkan melalui endpoint dengan auth atau token share yang tervalidasi.
- Nama tersimpan menggunakan UUID dan aset diberi header `X-Content-Type-Options: nosniff`.
- Operasi manajemen memverifikasi pemilik; endpoint share memvalidasi scope sebelum setiap aset dan unduhan.

### Batas implementasi awal
- Maksimum 50 file setiap batch; maksimum 500 MiB per file (nilai aplikasi).
- Thumbnail hanya untuk JPEG, PNG, dan WebP yang didukung GD. Gambar di atas 40 megapiksel atau yang diperkirakan melampaui anggaran memori PHP ditolak untuk mengurangi risiko kehabisan memori.
- SQLite adalah konfigurasi awal; MySQL tersedia melalui environment variables.
- Untuk MySQL lokal yang berjalan pada mesin yang sama, gunakan host loopback `127.0.0.1` agar koneksi tidak bergantung pada resolusi nama `localhost`.
- Autentikasi memakai email unik dan kata sandi. Migrasi pemulihan menghapus kolom username sementara dan mempertahankan email yang sudah tersimpan; kolom email nullable agar akun lama tanpa email tidak menyebabkan kehilangan data.
- Sesi server dan cookie login memakai masa simpan default 10 tahun serta autentikasi remember-me otomatis, bukan opsi checkbox. Masa simpan praktis tetap bergantung pada kebijakan cookie browser dan pembersihan data perangkat.
- Upload besar tetap bergantung pada konfigurasi PHP, Nginx, Livewire dan batas filesystem yang dijelaskan di [panduan deployment](../README.md).

### Kriteria penerimaan
- Pengunjung anonim tidak dapat membuka rute manajemen atau file privat.
- Tidak ada route pendaftaran.
- Login menerima email dan kata sandi; sesi persisten dapat diakhiri melalui logout.
- Aksi pada file, folder, dan Sampah tersedia di menu tiga titik dengan ikon serta nama tindakan yang jelas.
- Tampilan kotak/daftar mengubah layout folder dan file; pilihan tema tetap diterapkan saat navigasi Livewire.
- Mode grid menyediakan pilihan 3, 4, dan 5 kolom yang mengubah layout file serta folder.
- Link file/folder tidak dapat membaca aset di luar scope, walaupun ID file lain diketahui.
- Penghapusan biasa memindahkan item ke Sampah; penghapusan permanen membersihkan file fisik.
- Thumbnail tidak melebihi 450 px pada sisi terpanjang.
