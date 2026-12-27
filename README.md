# RSS Jadwal Sholat Surabaya

Feed RSS jadwal sholat Kota Surabaya, mengacu pada data Kemenag.

```
https://raw.githubusercontent.com/xilverkamui/rss-prayer-times/main/output/prayer_times_surabaya.xml
```

## Cara kerja
1. **Setahun sekali (Desember)**: `data-tahunan.yml` mengambil jadwal tahun depan ke `data/{tahun}-KOTA-SURABAYA.json`.
2. **Tiap hari**: `rss-surabaya.yml` menyusun feed berisi jadwal hari ini dan besok dari file itu, tanpa memanggil API.

Bila data hilang atau tidak valid, workflow gagal dan feed lama tidak ditimpa.

## Menjalankan manual
```bash
php getdata.php 2027
php prayer-times-surabaya.php output/prayer_times_surabaya.xml
```
Di web hosting, salin `prayer-times-surabaya.php`, `jadwal.php`, dan folder `data/`. Tambahkan `?output=html` untuk tampilan HTML.

## Sumber data
[MyQuran API v3](https://api.myquran.com/), yang bersumber dari Kemenag. Tanggal Hijriah adalah hasil perhitungan kalender dan bisa berbeda dari penetapan sidang isbat.
