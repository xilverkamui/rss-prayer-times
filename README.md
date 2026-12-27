# RSS Jadwal Sholat Surabaya

Feed RSS jadwal sholat Kota Surabaya, mengacu pada data Kemenag.

```
https://raw.githubusercontent.com/xilverkamui/rss-prayer-times/main/output/prayer_times_surabaya.xml
```

## Cara kerja
1. **Setahun sekali (30 Desember)**: `data-tahunan.yml` mengambil jadwal tahun depan ke `data/{tahun}-KOTA-SURABAYA.json`.
2. **Tiap malam**: `rss-surabaya.yml` mengganti isi feed dengan jadwal besok dari file itu, tanpa memanggil API.

Bila data hilang atau tidak valid, workflow gagal dan feed lama tidak ditimpa.

## Menjalankan manual
```bash
php getdata.php 2027
php prayer-times-surabaya.php output/prayer_times_surabaya.xml
```
Di web hosting, salin `prayer-times-surabaya.php`, `jadwal.php`, dan folder `data/`. Tambahkan `?output=html` untuk tampilan HTML.

## Sumber data
- **Jam sholat**: Kemenag, diambil lewat [MyQuran API v3](https://api.myquran.com/).
- **Tanggal Hijriah**: `data/awal-bulan-hijriah.json`, mengikuti Kalender Hijriah Indonesia terbitan Kemenag. Diisi manual setahun sekali. Bila sidang isbat menetapkan tanggal lain, ubah satu baris di file ini.
