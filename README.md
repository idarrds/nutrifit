# Nutrifit

Aplikasi jurnal kalori dan nutrisi harian untuk makanan Indonesia, lengkap dengan konsultasi coach gizi.
Proyek tugas besar mata kuliah ____ (isi nama mata kuliah dan kampus).

## Fitur
- Daftar, masuk, dan lupa kata sandi
- Jurnal makan harian: cari makanan Indonesia, atur porsi, ubah/hapus catatan, tambah makanan sendiri
- **Foto makanan**: AI mengenali makanan di foto dan memperkirakan kalori serta makronutrisi (Google Gemini)
- Beranda: ringkasan kalori, protein, karbo, lemak, dan tren 7 hari
- Progres: grafik berat badan, rata-rata mingguan, streak pencatatan, ringkasan bulanan
- Pengaturan target harian, dengan perkiraan kebutuhan kalori (rumus Mifflin-St Jeor)
- Coach gizi (premium): direktori, chat, jadwal video call, rencana makan mingguan, review mingguan
- Paket langganan dan alur pembayaran (simulasi)
- Notifikasi dalam aplikasi
- Tampilan responsif dengan menu bawah di HP

## Teknologi
Laravel, PHP 8.2+, MySQL, Blade, CSS murni, JavaScript murni (tanpa framework frontend).

## Keamanan
Kata sandi di-hash, pembatas laju login/daftar/chat, kepemilikan data dicek di tiap halaman,
perhitungan kalori dan harga dilakukan di server, header keamanan, dan token reset sandi sekali pakai.

## Cara menjalankan
1. `composer install`
2. Salin `.env.example` menjadi `.env`, lalu atur koneksi database (`DB_DATABASE=nutrifit`) dan
   `SESSION_DRIVER=file`, `CACHE_STORE=file`.
3. Import `database/nutrifit_database.sql` lewat phpMyAdmin atau `mysql -u root -p < database/nutrifit_database.sql`.
4. `php artisan key:generate`
5. (Opsional) Isi `GEMINI_API_KEY` di `.env` untuk mengaktifkan fitur foto makanan.
6. `php artisan nutrifit:demo` untuk menyiapkan akun demo, lalu `php artisan serve`.

## Akun demo
| Peran | Email | Kata sandi |
|---|---|---|
| Pengguna premium | rania@contoh.id | demo12345 |
| Coach | nadia@nutrifit.id | demo12345 |

## Tangkapan layar
(Tambahkan gambar di folder `docs/` dan tautkan di sini.)

## Keterbatasan dan rencana
- Pembayaran masih simulasi, belum terhubung payment gateway.
- Pesan suara, lampiran chat, dan scan barcode belum tersedia.
- Hasil foto makanan berupa perkiraan.
