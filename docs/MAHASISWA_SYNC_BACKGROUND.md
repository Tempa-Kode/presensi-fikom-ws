# Sinkronisasi Mahasiswa di Background

Sinkronisasi Mahasiswa berjalan melalui queue `mahasiswa-sync` agar pembuatan bcrypt untuk banyak NIM tidak melebihi batas waktu request web. Halaman Data Mahasiswa menampilkan progres dari 0% sampai 100% selama worker memproses antrean.

## Persiapan awal

Jalankan migration untuk membuat tabel antrean, job gagal, dan catatan progres sinkronisasi:

```bash
php artisan migrate
```

Pastikan `.env` menggunakan queue database:

```env
QUEUE_CONNECTION=database
```

## Menjalankan worker

Jalankan perintah berikut dan biarkan terminal tetap terbuka selama sinkronisasi berlangsung:

```bash
php artisan queue:work database --queue=mahasiswa-sync --timeout=60 --tries=1
```

Jika worker tidak berjalan, sinkronisasi akan tetap berada pada progres 0% karena job hanya menunggu di tabel `jobs`.

## Jika job gagal

Periksa tabel `failed_jobs` dan log aplikasi. Setelah memperbaiki penyebabnya, jalankan ulang sinkronisasi dari halaman Data Mahasiswa. Job diproses dalam kelompok maksimal 25 mahasiswa untuk menjaga waktu bcrypt setiap job tetap di bawah batas worker 60 detik.
