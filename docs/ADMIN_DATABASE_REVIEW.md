# Pemeriksaan admin dan database untuk presentasi MK

Tanggal pemeriksaan: 3 Desember 2026. Dokumen ini mengikuti migration proyek saat ini, bukan pengesahan atas ERD tugas yang belum disertakan.

## Status yang sudah diperiksa

- Aplikasi dari konfigurasi lokal saat diperiksa terhubung ke TiDB Cloud, database ps_seleraku. Semua 13 migration saat pemeriksaan awal sudah dijalankan.
- MySQL Laragon dapat diakses di 127.0.0.1:3306, database ps_seleraku. Semua 13 migration tersedia. Kolom pada 11 tabel bisnis/pendukung utama cocok dengan TiDB.
- Data TiDB dan Laragon terpisah. Jumlah baris berbeda dan tidak ada replikasi otomatis. Jangan mengedit website publik lalu mencari hasilnya pada database Laragon.
- CRUD katalog diuji melalui action admin Livewire dan halaman pengguna pada database tes. Insert/read/update/hide/delete juga diuji pada MySQL Laragon melalui model dan penyedia data website dalam transaksi rollback; tidak meninggalkan produk uji.
- Hapus katalog memakai soft delete (deleted_at). Produk hilang dari katalog aktif, riwayat tetap tersimpan, dan admin dapat memulihkan lewat filter Produk terhapus. Reservasi atau sesi aktif harus diselesaikan/dibatalkan dahulu.
- Platform konsol bisa dipilih dari daftar atau ditambahkan dengan tombol +. Nama sendiri maksimal 20 karakter mengikuti tipe kolom yang sudah ada. Nama baru disimpan di catalog_items.platform bersama produk, kemudian muncul sebagai pilihan produk berikutnya. Tidak ada tabel master platform terpisah.
- Nomor perangkat 01, 02, dst berasal dari stock katalog dan unit_number reservasi/sesi. Tidak ada tabel console_units terpisah pada implementasi ini.

## Pilih satu database untuk demonstrasi

Pilihan A: website publik + TiDB SQL Editor. Pilihan B: Laravel lokal + MySQL Laragon. Jika guru meminta data di Laragon, gunakan pilihan B untuk demonstrasi CRUD.

Untuk pilihan B, buka terminal PowerShell baru di folder proyek. Nilai berikut hanya berlaku pada proses terminal dan tidak mengganti file .env TiDB:

~~~powershell
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_DATABASE = 'ps_seleraku'
$env:DB_USERNAME = 'root'
$env:DB_PASSWORD = ''
$env:APP_URL = 'http://127.0.0.1:8000'
& 'C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe' artisan config:clear
& 'C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe' artisan migrate:status
& 'C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe' artisan serve --host=127.0.0.1 --port=8000
~~~

DB_USERNAME/DB_PASSWORD di atas mengikuti konfigurasi Laragon laptop saat pemeriksaan; sesuaikan jika MySQL lokal diubah. Tutup terminal itu setelah demonstrasi. Jangan menjalankan migrate:fresh pada database yang berisi data.

## Pemetaan tindakan ke tabel dan SQL

| Tindakan | Tabel utama | Bentuk SQL |
| --- | --- | --- |
| Tambah/edit/hapus konsol atau makanan | catalog_items | INSERT / UPDATE; hapus mengisi deleted_at |
| Ubah judul, kontak, alamat website | site_contents.data (JSON) | UPDATE |
| Pemain membuat reservasi | rental_reservations | INSERT |
| Konfirmasi/tolak reservasi | rental_reservations.status | UPDATE |
| Mulai/jeda/lanjut/akhiri waktu | play_sessions + rental_reservations.play_session_id/status | INSERT / UPDATE |
| Tambah waktu disetujui | rental_extension_requests + play_sessions + rental_reservations | INSERT / UPDATE |
| Pesan makanan | food_orders + food_order_items + catalog_items.stock | INSERT / UPDATE |
| Pembayaran demo gabungan | test_payments, terhubung reservasi dan pesanan menu | INSERT / UPDATE |
| Unggah/pemeriksaan jaminan harian | rental_identities + rental_reservations | INSERT / UPDATE |
| Notifikasi admin | notifications | INSERT / UPDATE read_at |

Contoh Eloquent dari action admin: CatalogItem::create($data) menghasilkan INSERT INTO catalog_items; $item->update($data) menghasilkan UPDATE catalog_items WHERE id = ?; $item->delete() menghasilkan DELETE FROM catalog_items WHERE id = ?. Nama tabel mengikuti model, bukan penyimpanan di browser. Tarif transaksi disalin saat dipesan agar perubahan harga katalog tidak mengubah riwayat lama.

## ERD implementasi saat ini

Samakan dengan ERD tugas sebelum presentasi. Jika ERD tugas memiliki master platform atau tabel perangkat terpisah, rancangan tersebut belum identik dengan implementasi berikut.

~~~mermaid
erDiagram
    users ||--o{ rental_reservations : memesan
    catalog_items ||--o{ rental_reservations : disewa
    catalog_items ||--o{ play_sessions : digunakan
    users ||--o{ play_sessions : dibuat_admin
    play_sessions o|--o| rental_reservations : tertaut
    rental_reservations ||--o{ rental_extension_requests : tambahan_waktu
    users o|--o{ rental_extension_requests : diputuskan_admin
    users ||--o{ food_orders : memesan
    food_orders ||--o{ food_order_items : berisi
    catalog_items ||--o{ food_order_items : referensi_menu
    users ||--o{ test_payments : memiliki
    rental_reservations o|--o| test_payments : pembayaran_demo
    food_orders o|--o| test_payments : pembayaran_demo
    rental_reservations ||--o| rental_identities : jaminan
    users o|--o{ rental_identities : diperiksa_admin
    users ||--o{ notifications : penerima_polimorfik
~~~

Relasi notifications menggunakan notifiable_type dan notifiable_id (polimorfik Laravel), bukan foreign key langsung ke users. site_contents berdiri sendiri sebagai konfigurasi website. sessions/cache/jobs dan tabel autentikasi pendukung dapat ditambahkan ke ERD teknis jika diminta guru. Pembayaran masih simulasi dan bukan transaksi uang sungguhan.

## Urutan demonstrasi pada satu laptop

1. Buka Laravel lokal /admin/login, halaman pelanggan, dan HeidiSQL/phpMyAdmin dari Laragon pada laptop yang sama.
2. Jalankan SQL pada scripts/presentation-readonly.sql, tunjukkan nama database aktif.
3. Tambah produk dengan nama mudah dicari; tunjukkan baris baru pada catalog_items dan kartu pada website.
4. Edit harga/stok/platform; refresh hasil SELECT dan halaman website.
5. Buat satu reservasi dan pembayaran demo; tunjukkan foreign key, status, dan total di tabel terkait.
6. Konfirmasi dan mulai sesi di admin; tunjukkan play_sessions dan timer pelanggan.
7. Hapus hanya produk demo yang belum dipakai transaksi. Tunjukkan deleted_at pada produk terhapus, lalu pulihkan melalui filter Produk terhapus.
8. Simpan proyek, ERD asli, materi, browser admin/pelanggan, database client, dan Android Studio pada laptop yang terhubung HDMI. Uji koneksi dan APK sebelum giliran tampil.

Jangan menampilkan .env, kata sandi, secret OAuth, token, hash password, atau foto identitas di TV. SQL contoh memilih kolom yang diperlukan untuk penjelasan.
