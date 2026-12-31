# RSS Jadwal Sholat Surabaya

Feed RSS jadwal sholat Kota Surabaya, mengacu pada data Kemenag.

## Cara pakai
Tambahkan URL ini ke RSS reader atau aplikasi lain yang bisa membaca RSS:

```
https://raw.githubusercontent.com/xilverkamui/rss-prayer-times/main/output/prayer_times_surabaya.xml
```

Isinya dua jadwal, hari ini dan besok. Tiap jadwal memuat tanggal Masehi dan Hijriah, imsak, Subuh, Dhuhur, Ashar, Maghrib, dan Isya.

Isi jadwal tersedia dalam dua format:
- `description`: teks polos dengan baris baru biasa, untuk bot Telegram.
- `content:encoded`: HTML dengan `<br>`, untuk RSS reader.

## Yang perlu diperhatikan
- **Hanya untuk Kota Surabaya**, dengan jam dalam WIB.
- **Jadwal terbit sehari sebelumnya**, mulai sekitar 00:23 WIB. Item terbaru adalah jadwal besok, jadi selalu lihat tanggal di judulnya.
- **Waktu terbit tidak pasti.** GitHub Actions bisa telat beberapa jam, jadi feed ini tidak cocok sebagai alarm atau pengingat tepat waktu sholat.
- **Tanggal Hijriah bisa berbeda dari sidang isbat**, terutama awal Ramadan, Syawal, dan Zulhijah.
- **Bila feed tidak berganti**, cek tab Actions. Saat data bermasalah, jadwal lama sengaja dipertahankan.

## Cara kerja
1. **Setahun sekali (30 Desember)**: `data-tahunan.yml` mengambil jadwal tahun depan ke `data/{tahun}-KOTA-SURABAYA.json`.
2. **Tiap hari (00:23 WIB, dengan tiga cadangan)**: `rss-surabaya.yml` mengisi feed dengan jadwal hari ini dan besok dari file itu, tanpa memanggil API.

Bila data hari ini hilang atau tidak valid, workflow gagal dan feed lama tidak ditimpa. Bila hanya data besok yang bermasalah, jadwal hari ini tetap terbit dan workflow ditandai gagal.

## Menjalankan manual
```bash
php getdata.php 2027
php prayer-times-surabaya.php output/prayer_times_surabaya.xml
```
Di web hosting, salin `prayer-times-surabaya.php`, `jadwal.php`, dan folder `data/`. Tambahkan `?output=html` untuk tampilan HTML.

## Sumber data
- **Jam sholat**: Kemenag, diambil lewat [MyQuran API v3](https://api.myquran.com/).
- **Tanggal Hijriah**: `data/awal-bulan-hijriah.json`, mengikuti Kalender Hijriah Indonesia terbitan Kemenag. Diisi manual setahun sekali. Bila sidang isbat menetapkan tanggal lain, ubah satu baris di file ini.
