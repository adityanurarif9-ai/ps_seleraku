# Verifikasi email pelanggan

Status awal: fitur disiapkan, EMAIL_VERIFICATION_REQUIRED default false untuk menjaga akses Production sampai layanan pengiriman email benar-benar siap. Mengisi konfigurasi SMTP lalu mengaktifkan flag diperlukan sebelum akun manual diwajibkan verifikasi.

## Alur

1. Pemain daftar dengan email dan kata sandi. Server menyimpan email_verified_at = NULL.
2. Jika EMAIL_VERIFICATION_REQUIRED=true, server mengirim email dan mengarahkan pemain ke /email/verify. Halaman akun, keranjang, dan transaksi dilindungi middleware EnsurePlayerEmailVerified.
3. Pemain membuka tautan bertanda tangan yang berlaku 60 menit. Harus login sebagai pemilik alamat tersebut. ID, hash email dan tanda tangan diverifikasi di server; client tidak dapat menandai sendiri sebagai terverifikasi.
4. Setelah konfirmasi, server mengisi email_verified_at dan membuka beranda. Kirim ulang tersedia dengan batas satu email per akun per menit, ditambah pembatasan rute.
5. Google tetap hanya menerima identitas dengan email_verified=true dari provider. Admin memakai autentikasi dan kebijakan panel terpisah; aktivasi fitur ini tidak mengunci akun pengelola.

MAIL_MAILER=log/array bukan pengiriman sungguhan ke Gmail. Halaman menjelaskan layanan belum siap, bukan mengklaim email telah dikirim. Array hanya dianggap siap saat automated testing. Jika SMTP gagal, akun tetap ada, status tetap belum terverifikasi, dan pengguna dapat mencoba lagi setelah satu menit. Log error hanya memuat jenis exception.

## Resend melalui SMTP

1. Buat/login akun Resend, tambahkan domain pengirim, lalu verifikasi DNS di Cloudflare menggunakan nilai yang diberikan akun Resend. Jangan menyalin contoh nilai DNS sebagai nilai asli. Receiving/inbound tidak diperlukan untuk mengirim verifikasi; jangan mengganti MX penerimaan domain yang sudah dipakai layanan lain.
2. Buat API key dengan izin mengirim email pada domain tersebut. Simpan sendiri di Vercel, jangan kirim ke chat, Git, screenshot, atau source code.
3. Pada proyek Vercel ps-seleraku, isi Environment Variables khusus Production:

| Key | Nilai |
| --- | --- |
| MAIL_MAILER | smtp |
| MAIL_SCHEME | smtps |
| MAIL_HOST | smtp.resend.com |
| MAIL_PORT | 465 |
| MAIL_USERNAME | resend |
| MAIL_PASSWORD | API key Resend; simpan sebagai Sensitive |
| MAIL_FROM_ADDRESS | noreply@flexboxstudio.site jika domain itu sudah Verified |
| MAIL_FROM_NAME | PS Seleraku |
| APP_URL | https://ps.flexboxstudio.site |
| EMAIL_VERIFICATION_REQUIRED | true, setelah pengiriman sudah siap |

4. Redeploy Production agar konfigurasi terbaca. Uji pendaftaran menggunakan alamat email sendiri, buka Gmail dan konfirmasi tautannya. Periksa folder Spam/Promosi jika belum terlihat. Dashboard Resend mencatat email keluar dan status pengiriman.
5. Aktifnya flag juga mengharuskan pemain lama dengan email_verified_at masih NULL untuk verifikasi saat login berikutnya. Tidak perlu menghapus akun, mengubah APP_KEY, atau menjalankan migration baru.

Dokumentasi resmi: https://resend.com/docs/send-with-smtp dan https://resend.com/docs/guides/dns/cloudflare

## Pengujian

php artisan test --filter=EmailVerificationTest

Tes menggunakan SQLite in-memory, notifikasi palsu, dan transport array. Tidak mengirim pesan ke alamat pengguna nyata. Uji inbox Gmail sungguhan tetap wajib setelah SMTP dikonfigurasi.
