<?php
// Fungsi bersama: baca dan validasi data jadwal setahun di folder data/

const KOTA = 'KOTA SURABAYA';
const WAKTU = ['imsak', 'subuh', 'terbit', 'dhuha', 'dzuhur', 'ashar', 'maghrib', 'isya'];

function fileJadwal(int $tahun): string {
    return __DIR__ . "/data/{$tahun}-" . str_replace(' ', '-', KOTA) . '.json';
}

// Jadwal dianggap sah bila semua waktu terisi HH:MM dan urut dari imsak sampai isya
function jadwalValid(array $j): bool {
    $sebelum = '';
    foreach (WAKTU as $w) {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $j[$w] ?? '') || $j[$w] <= $sebelum) return false;
        $sebelum = $j[$w];
    }
    return !empty($j['tanggal']) && !empty($j['hijri']);
}

// Mengembalikan jadwal setahun dengan kunci YYYY-MM-DD, atau error bila ada hari yang hilang/rusak
function bacaTahun(int $tahun): array {
    $file = fileJadwal($tahun);
    if (!is_file($file)) throw new RuntimeException("Data {$tahun} belum ada: jalankan php getdata.php {$tahun}");
    $data = json_decode(file_get_contents($file), true);
    $hasil = [];
    foreach ($data['data']['jadwal'][$tahun] ?? [] as $bulan) {
        foreach ($bulan['schedule'] as $j) $hasil[$j['date']] = $j;
    }
    for ($d = new DateTimeImmutable("$tahun-01-01"); $d->format('Y') == $tahun; $d = $d->modify('+1 day')) {
        $tgl = $d->format('Y-m-d');
        if (!isset($hasil[$tgl]) || !jadwalValid($hasil[$tgl])) throw new RuntimeException("Data {$tgl} hilang atau tidak valid");
    }
    return $hasil;
}

// API kadang menulis "30 Rajab" lalu "2 Syakban" pada bulan 29 hari; yang benar "1 Syakban"
function koreksiHijriah(array $perBulan): array {
    $berikut = '';
    for ($b = count($perBulan) - 1; $b >= 0; $b--) {
        for ($h = count($perBulan[$b]['schedule']) - 1; $h >= 0; $h--) {
            $j = &$perBulan[$b]['schedule'][$h];
            if (str_starts_with($j['hijri'], '30 ') && str_starts_with($berikut, '2 ')) $j['hijri'] = '1' . substr($berikut, 1);
            $berikut = $j['hijri'];
            unset($j);
        }
    }
    return $perBulan;
}
