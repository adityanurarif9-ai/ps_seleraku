# Hapus konsol dan alarm otomatis

## Hapus katalog

Admin sekarang dapat menekan Hapus pada konsol maupun menu, termasuk produk yang memiliki riwayat. Ini soft delete: Eloquent mengisi catalog_items.deleted_at, bukan menghapus baris fisik atau riwayat. Katalog publik dan pemesanan baru tidak memakai produk yang dihapus. Relasi riwayat memakai withTrashed agar nama produk, struk dan rincian lama tetap dapat dibaca.

Filter Produk terhapus -> Hanya data yang dihapus -> Pulihkan mengembalikan produk. Nama yang sama masih terikat indeks unik; pulihkan produk lama untuk memakai nama tersebut kembali. Penghapusan permanen tidak ditawarkan kepada admin.

Konsol dengan reservasi pending/confirmed/playing atau sesi running yang belum habis / paused tidak dapat dihapus. Admin mendapatkan pesan untuk menyelesaikan atau membatalkan dahulu. Pengecekan di model dan transaksi menjaga stok/reservasi saat tindakan admin dilakukan bersamaan dengan pemesanan.

Migration: 2026_12_03_230000_add_catalog_soft_deletes. Tidak menghapus produk atau memindahkan data.

## Alarm

Halaman rental dan demo tidak lagi memiliki tombol aktif/nonaktif suara atau slider volume. AudioContext dicoba otomatis dan dilanjutkan saat pointer/keyboard biasa digunakan, mengikuti kebijakan autoplay browser. Tidak meminta izin notifikasi secara paksa. Jika izin notifikasi sudah diberikan sebelumnya, pemberitahuan sistem dapat dipakai.

Setelah waktu server mencapai nol, modal muncul dan bunyi berulang sampai diakui, durasi ditambah, atau sesi selesai. Mengakui alarm hanya menghentikan bunyi; tidak mengubah ends_at, status, atau durasi di database. Pengaturan volume/senyap OS, halaman ditutup, perangkat terkunci dan kebijakan browser tetap berada di luar kendali website. Website tidak dapat menjamin suara keras pada semua perangkat atau mematikan PlayStation secara fisik.

Halaman admin Sesi Main memiliki pemantauan /admin/session-alerts setiap 5 detik. Hanya admin yang boleh membaca endpoint. Daftar waktu habis ditentukan dari ends_at dan status running di database server, mencakup hingga 100 sesi meskipun tabel admin sedang dipaginasi. Menutup atau membisukan halaman pelanggan tidak mengubah hasil ini. Admin tetap perlu mengakhiri sesi atau memberi waktu tambahan sesuai prosedur.

Tes: CatalogRemovalAndAlertsTest dan tests/Browser/rental-alert.test.cjs. Pengujian audio memakai mock; pengujian izin dan suara pada HP fisik tetap diperlukan.
