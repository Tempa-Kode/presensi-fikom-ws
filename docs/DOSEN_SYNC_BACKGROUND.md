# Sinkronisasi Dosen di Background

Sinkronisasi data Dosen dikirim ke antrean `dosen-sync`. Jalankan worker berikut agar proses dari dashboard dapat berjalan dan progresnya diperbarui:

```bash
php artisan queue:work database --queue=dosen-sync --timeout=60 --tries=1
```

Sebelum digunakan di lingkungan baru, jalankan migrasi terlebih dahulu:

```bash
php artisan migrate
```

Setiap pekerjaan memproses maksimal 25 data Dosen. Dashboard akan menampilkan jumlah dan persentase data yang sudah selesai diproses.
