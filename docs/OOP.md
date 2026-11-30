# Penerapan OOP PS Seleraku

OOP (Object-Oriented Programming) menyusun program menjadi objek yang mempunyai data dan perilaku. Proyek ini menggunakan PHP/Laravel pada server dan Kotlin pada aplikasi Android.

## Contoh yang berjalan: perhitungan tarif reservasi

1. Pengguna memilih sewa per jam (mode lounge) atau per hari (mode daily).
2. RentalReservationController menerima permintaan dan memakai objek RentalReservationManager.
3. Manager meminta objek tarif kepada RentalPricing melalui forMode().
4. Objek HourlyRentalTariff atau DailyRentalTariff memvalidasi durasi, mengambil harga konsol dari katalog admin, dan menghitung biaya.
5. Manager menyimpan hasil reservasi ke database. Tampilan pengguna dan admin membaca data yang sama.

Contoh: Rp15.000/jam untuk 90 menit menghasilkan Rp22.500; Rp150.000/hari untuk 2 hari menghasilkan Rp300.000. Harga contoh mengikuti harga konsol, bukan angka yang ditanam dalam class tarif.

## Empat konsep OOP

| Konsep | Bukti pada kode | Fungsi |
| --- | --- | --- |
| Encapsulation | properti private readonly pada RentalPricing dan RentalReservationManager; billingMinutes() protected | Dependensi dan detail periode tagihan tidak dapat diubah langsung dari luar objek. |
| Abstraction | abstract class RentalTariff | Menetapkan operasi umum durationMinutes(), unitRate(), dan totalPrice() tanpa mengharuskan pemanggil mengetahui detail tiap mode. |
| Inheritance | HourlyRentalTariff dan DailyRentalTariff extends RentalTariff | Kedua class mewarisi perhitungan total dan penanganan durasi tidak valid dari induknya. |
| Polymorphism | forMode() mengembalikan RentalTariff; manager memanggil method yang sama pada dua jenis objek | Pemanggilan durationMinutes() dan unitRate() menjalankan perilaku sesuai objek tarif yang dipilih. |

## Lokasi kode

- app/Domain/Rentals/RentalTariff.php: class abstrak dan perhitungan bersama.
- app/Domain/Rentals/HourlyRentalTariff.php: pilihan 30–480 menit dan tarif per jam.
- app/Domain/Rentals/DailyRentalTariff.php: pilihan 1–7 hari dan tarif harian.
- app/Services/RentalPricing.php: memilih objek tarif berdasarkan mode.
- app/Services/RentalReservationManager.php: memakai objek tarif dalam alur reservasi sebenarnya.
- app/Models/CatalogItem.php: objek produk, harga, stok, dan foto.
- app/Models/RentalReservation.php: objek reservasi beserta status dan perilakunya.

Laravel membuat dan memasukkan objek dependensi lewat constructor (dependency injection). Controller menangani HTTP, service mengatur proses, sedangkan model menangani data domain dan relasinya.

## Android Studio

android/app/src/main/java/site/flexboxstudio/psseleraku/MainActivity.kt merupakan class Kotlin yang mewarisi LauncherActivity. LaunchPolicy.kt menggunakan object Kotlin untuk aturan URL yang boleh dibuka. Keduanya sudah memakai bentuk OOP.

Aplikasi Android saat ini memakai Trusted Web Activity (TWA). UI katalog dan proses perhitungan reservasi tetap berasal dari website/server PHP, sehingga logika tarif tidak perlu diduplikasi ke Kotlin. Ini bukan aplikasi dengan setiap halaman ditulis ulang dalam XML atau Compose.

## Penjelasan singkat untuk presentasi

“PS Seleraku menerapkan OOP pada proses reservasi. Ada class abstrak RentalTariff yang diturunkan menjadi tarif per jam dan per hari. Manager menggunakan objek tarif melalui operasi yang sama, sedangkan validasi durasi dan periode tagihannya mengikuti jenis objek. Data harga tetap diambil dari katalog admin.”
