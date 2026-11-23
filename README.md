# Kedai Kopi Senja

# 1. Ringkasan
Kedai Kopi Senja adalah sistem pemesanan dan stok bahan untuk kafe milik Kak Rani, terdiri dari website untuk Kasir dan Manajer serta aplikasi Android untuk Pelanggan. Sistem ini dibuat untuk menggantikan pencatatan pesanan di kertas dan penghitungan stok manual setelah kedai tutup, supaya menu yang bahannya habis tidak bisa lagi dipesan, stok bahan berkurang otomatis sesuai resep, struk (subtotal, service 5%, pajak 10%) terhitung otomatis tanpa berubah pada pesanan lama walau harga menu naik, dan Manajer bisa melihat HPP, margin, serta bahan yang menipis. Alur kerjanya dimulai dari Manajer yang mengatur bahan, menu, dan resep (atau mengimpor dari CSV), lalu Pelanggan memesan lewat aplikasi atau Kasir membuat pesanan di web. Setelah itu Kasir memproses pesanan sampai selesai, Pelanggan memantau status dan struknya di aplikasi, dan Manajer melihat laporan penjualan.

# 2. Teknologi
- Web & Backend: PHP 8.5, Laravel 13, dan Filament 4 ,dipilih karena Filament menyediakan tabel, form, dan pembatasan hak akses per peran dengan cepat.
- Database: MYSQL
- REST API & Autentikasi Mobile: Laravel Sanctum, dipilih untuk menghubungkan aplikasi Android pelanggan dengan server.
- Aplikasi Mobile: Ionic React 8, React, TypeScript, dan Capacitor (menghasilkan file APK Android), dipilih karena komponen tampilan mobile sudah tersedia 

# 3. Cara menjalankan server
Langkah ini dibuat untuk perangkat: Windows

1. Nyalakan database, lalu buat database baru bernama cafe.

2. Clone repositori dan masuk ke folder proyek melalui terminal:
git clone (https://github.com/mnabilawil01-rgb/Cafe_Kedai_senja_UKK.git)
cd Cafe_Kedai_senja_UKK

3. Instal dependensi Laravel dan buat file .env:
composer install
copy .env.example .env
php artisan key:generate

4. Buka file .env lalu sesuaikan pengaturan database dan layanan Supplier:
DB_CONNECTION=MYSQL
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cafe
DB_USERNAME=root
DB_PASSWORD=

LAYANAN_URL=https://ukksmkn1katapang.next-it.co.id/kafe
LAYANAN_API_KEY=lVWMc6V2SXhkeXjRMioax61WUuRhy2VW

5. Jalankan migrasi tabel dan seeder awal untuk membuat akun Manajer dan Kasir:
php artisan migrate
php artisan db:seed

6. Impor 3 file CSV data awal secara berurutan lewat tombol Impor CSV di panel (/admin) dengan akun Manajer: bahan.csv (menu Bahan), menu.csv (menu Menu), lalu resep.csv (menu Resep).
php artisan db:seed 

7. Jalankan server Laravel dengan host 0.0.0.0 supaya bisa diakses oleh HP Android pelanggan dalam satu jaringan Wi-Fi atau Hotspot:
php artisan serve --host=0.0.0.0 --port=8000

Alamat akses lokal:
Panel Kasir dan Manajer: http://127.0.0.1:8000/admin

# 4. Cara memasang APK

1. Pastikan laptop server dan HP Android terhubung ke satu jaringan Wi-Fi atau Mobile Hotspot yang sama. Cek alamat IPv4 laptop dengan perintah ipconfig. Jika memakai Mobile Hotspot dari laptop Windows, alamat IP bawaannya biasanya 192.168.137.1.

2. Salin file apk/kedai-kopi-senja.apk dari repositori ini ke HP Android.

3. Instal file APK tersebut di HP.

4. Pastikan server Laravel di laptop sudah menyala menggunakan perintah php artisan serve --host=0.0.0.0 --port=8000.

5. Buka aplikasi Kedai Kopi Senja di HP. 

# 5. Akun Uji

1. Manajer (Web /admin)
   Username: manajer
   Password: manajer123
   Keterangan: Kelola bahan, menu, resep, stok masuk, lihat laporan; tidak bisa membuat pesanan.

2. Kasir (Web /admin)
   Username: kasir
   Password: kasir123
   Keterangan: Membuat pesanan, memproses, menyelesaikan, membatalkan, dan mereset password pelanggan; tidak bisa melihat resep, HPP, dan margin.

3. Pelanggan (APK Android)
   No HP: 
   Password: 
   Keterangan: Daftar sendiri lewat tombol Daftar di APK, atau pakai akun ini.

# 6. Letak Berkas

1. Migrasi Database:
   database/migrations/

2. Impor Data Awal CSV:
   - Pembaca CSV bersama: app/Models/Bahan.php (fungsi bacaCsv)
   - Tombol impor di panel (/admin): app/Filament/Resources/ (pada ListBahans.php, ListMenus.php, dan ListReseps.php)

3. Seeder Data Demo:
   database/seeders/DemoSeeder.php

4. Perintah Menjalankan Seeder:
   php artisan db:seed 

5. Seeder Akun Staf:
   database/seeders/DatabaseSeeder.php (membuat akun Manajer dan Kasir; php artisan db:seed)

6. Aturan Pesanan, Stok, dan Struk:
   app/Models/Pesanan.php

7. REST API:
   routes/api.php dan app/Http/Controllers/Api/

8. Dokumentasi, Kode Sumber APK, dan APK:
   - ERD: docs/erd/
   - UML Class Diagram: docs/uml/
   - Kode sumber aplikasi: cafe_pelanggan/
   - File APK Android: apk/kedai-kopi-senja.apk

# 7. Keputusan Anda

1. Cara Menyimpan Harga Transaksi Lama:
   Saat pesanan dibuat, harga menu saat itu disalin ke kolom harga_satuan pada tabel detail_pesanan, dan subtotal, biaya_layanan, pajak, serta total disimpan di tabel pesanan. Dengan cara ini, jika Manajer mengubah harga menu di kemudian hari, struk dan laporan pesanan lama tidak ikut berubah.

2. Aturan Validasi Format Nomor HP Pelanggan:
   Selain tidak boleh ada huruf dan tidak boleh sama dengan akun lain, nomor HP hanya boleh berisi angka (0-9) dengan panjang 10 sampai 15 digit. Password minimal 8 karakter.

3. Cara Menangani Data Awal CSV yang Belum Rapi Saat Impor:
   - Satuan Bahan (bahan.csv): Satuan kg diubah menjadi g dan liter menjadi ml (dikali 1000). Stok dikali 1000 dan harga per satuan dibagi 1000 mengikuti satuan baru.
   - Nama Ganda (bahan.csv dan menu.csv): Nama dirapikan (huruf kecil, spasi dan tanda baca berlebih dibuang) lalu dibandingkan. Nama yang sudah ada dilewati.
   - Baris Rusak: Baris dengan nilai tidak valid atau kolom tidak sesuai dilewati dan dicatat di storage/logs/laravel.log.
   - Nama Bahan Salah Ketik (resep.csv): Dicocokkan ke bahan terdaftar dengan kemiripan teks (similar_text). Dianggap cocok bila kemiripan minimal 85%.
   - Bahan Tidak Dikenal (resep.csv): Bila tidak ada bahan yang cukup mirip, baris resep tidak diimpor.
   - Batas Minimum Awal: Diisi 0 untuk semua bahan, Manajer mengaturnya sendiri setelah impor.

4. Cara Reset Password Pelanggan:
   Kasir membuka menu Reset Password Pelanggan, mencari nomor HP, lalu mengisi password sementara (minimal 8 karakter). Pelanggan wajib mengganti password tersebut saat login berikutnya, dan sebelum diganti hanya bisa mengakses layar ganti password.

5. Saat Layanan Supplier Tidak Bisa Dihubungi:
   Harga bahan terakhir yang tersimpan tetap dipakai, dan notifikasi menampilkan tanggal pembaruan harga terakhir.

# 8. Lembar Self-Check

Daftar Penerimaan (14 Butir Wajib):

1. Kelola bahan (satuan dasar, nama tidak ganda), menu (bisa dinonaktifkan), dan resep (multi bahan, takaran)
   Klaim: Ya
   Langkah Uji: Login Manajer -> menu Bahan, Menu, Resep -> tambah bahan dengan nama yang sama (ditolak), tambah menu lalu nonaktifkan, buat resep dengan 2 bahan.

2. Pencatatan stok masuk; batas minimum per bahan diatur Manajer dan daftar bahan menipis langsung mengikutinya
   Klaim: Ya
   Langkah Uji: Login Manajer -> menu Stok Masuk -> catat stok masuk lalu cek stok bahan bertambah. Ubah batas minimum bahan lalu buka Laporan -> Bahan Menipis.

3. Pesanan dengan beberapa item; stok bahan berkurang sesuai resep x jumlah porsi; menu tanpa resep atau nonaktif tidak dapat dipesan
   Klaim: Ya
   Langkah Uji: Login Kasir -> menu Pesanan -> pesan 2 menu berbeda -> bandingkan stok bahan sebelum dan sesudah. Menu tanpa resep atau nonaktif tidak muncul di pilihan.

4. (Butir Inti) Pesanan ditolak bila bahan tidak cukup, kebutuhan gabungan antar item dihitung benar
   Klaim: Ya
   Langkah Uji: Setelah seeder demo (Susu UHT 300 ml), pesan dua menu yang sama-sama memakai Susu UHT sehingga total kebutuhan melebihi 300 ml -> pesanan ditolak dengan pesan "Stok kurang", stok tidak berubah.

5. Menu otomatis berstatus Habis bila bahan tidak cukup untuk 1 porsi
   Klaim: Ya
   Langkah Uji: Turunkan stok satu bahan di bawah takaran resep -> menu berstatus Habis di daftar menu web dan di APK (tombol berubah menjadi Habis).

6. Status pesanan berjenjang, loncat ditolak; batal hanya saat Baru, hanya oleh Kasir, dan stok kembali
   Klaim: Ya
   Langkah Uji: Login Kasir -> pesanan Baru hanya punya tombol Proses dan Batalkan; setelah Diproses hanya tombol Selesai. Batalkan pesanan Baru lalu cek stok bahan kembali. Login Manajer -> menu Pesanan tidak tersedia.

7. (Butir Inti) Struk: subtotal, service 5%, pajak 10% (urutan benar), total; struk lama tidak berubah bila harga jual menu diubah
   Klaim: Ya
   Langkah Uji: Buat pesanan lalu buka Struk (subtotal 50.000 -> service 2.500 -> pajak 5.250 -> total 57.750). Ubah harga menu lewat Manajer, lalu buka lagi struk pesanan lama -> angka tidak berubah.

8. HPP dan margin per menu dari resep
   Klaim: Ya
   Langkah Uji: Login Manajer -> menu Menu -> kolom HPP dan Margin tampil. Login Kasir -> kolom HPP dan Margin tidak tampil.

9. Laporan penjualan per menu, bahan menipis, margin per menu; hak akses hanya Manajer (juga lewat alamat langsung); Kasir melihat daftar menu tanpa resep, HPP, margin; Manajer tidak membuat pesanan dan tidak mengubah statusnya
   Klaim: Ya
   Langkah Uji: Login Manajer -> menu Laporan, ubah rentang tanggal. Login Kasir -> buka /admin/laporan, /admin/reseps, /admin/bahans lewat alamat langsung (ditolak).

10. Data awal CSV: satuan dinormalkan, nama bahan salah ketik di resep dicocokkan, bahan tidak dikenal tidak diimpor, batas minimum awal 0
    Klaim: Ya
    Langkah Uji: Impor bahan.csv, menu.csv, resep.csv lewat tombol Impor CSV -> cek satuan bahan hanya g/ml/pcs, resep dengan nama salah ketik tetap berisi bahan yang benar, bahan tidak dikenal tidak masuk resep, batas minimum semua bahan 0.

11. Integrasi Supplier (dengan API key), fallback harga terakhir + tanggal
    Klaim: Ya
    Langkah Uji: Login Manajer -> menu Bahan -> klik Update Harga API -> harga dan tanggal diperbarui. Ubah LAYANAN_API_KEY di .env menjadi salah, ulangi -> muncul notifikasi dengan tanggal pembaruan terakhir dan harga tidak berubah.

12. Akun pelanggan lengkap (APK): daftar sendiri dengan nomor HP unik + password minimal 8 karakter, login dengan nomor HP, ganti password, lupa password direset Kasir (wajib ganti saat login berikutnya), logout
    Klaim: Ya
    Langkah Uji: Daftar di APK (no HP huruf/kurang dari 10 digit ditolak, no HP kembar ditolak), login, ganti password dari tab Akun. Login Kasir -> Reset Password Pelanggan -> login APK dengan password sementara -> layar terkunci di ganti password. Logout dari tab Akun.

13. Pelanggan (APK) memesan dengan memilih nomor meja; aturan pesanan dan stok sama dengan pesanan dari Kasir; hanya boleh satu pesanan berstatus Baru pada satu waktu
    Klaim: Ya
    Langkah Uji: Di APK pilih menu, buka Keranjang, pilih meja dan metode bayar, Pesan sekarang. Coba pesan lagi saat pesanan pertama masih Baru -> ditolak. Pesan melebihi stok -> ditolak dengan pesan stok kurang.

14. Pelanggan (APK) memantau status dan struk pesanannya sendiri; pesanan orang lain tidak bisa dibuka
    Klaim: Ya
    Langkah Uji: Buka tab Pesanan di APK -> status berubah otomatis setelah Kasir memproses (tanpa tombol refresh). Akses GET /api/pesanan/{id} milik pelanggan lain dengan token berbeda -> 404.

Fitur Opsional yang Dikerjakan:
- O1 (Ukuran Reguler dan Large): Tidak
- O2 (Promo happy hour): Tidak
- O3 (Penyesuaian stok): Tidak
- O4 (Laporan jam ramai): Tidak
- O5 (Reset password lewat email): Tidak
Keterangan: Fokus menyelesaikan 14 butir penerimaan utama terlebih dahulu.

# 9. Belum Selesai / Keterbatasan

1. Seluruh fitur opsional (O1 sampai O5) belum dikerjakan karena fokus menyelesaikan 14 butir penerimaan utama terlebih dahulu.

# 10. Referensi dan Bantuan

1. Dokumentasi Resmi:
   Dokumentasi Laravel, Filament, Laravel Sanctum, Ionic React, dan Capacitor digunakan sebagai acuan konfigurasi backend, autentikasi API, dan proses build APK Android.

2. Bantuan AI:
   Digunakan untuk menjelaskan konsep, membantu menyusun kerangka awal kode (resource Filament, halaman Laporan dan Ganti Password, tombol impor CSV, layar APK, dan gaya tampilan dari desain Figma saya), membantu debugging error (impor, versi paket npm, dan build Gradle).

   Bagian yang disesuaikan dan dikerjakan secara mandiri: merancang desain tampilan APK di Figma, membuat class diagram dan ERD awal, menulis model dan migrasi database, menghubungkan aplikasi dengan REST API, menentukan aturan dan keputusan sistem, menjalankan impor CSV serta mengatur konfigurasi .env, membangun dan memasang APK, serta menguji langsung alur web dan APK.
