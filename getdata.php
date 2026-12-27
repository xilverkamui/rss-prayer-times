<?php
// Ambil jadwal sholat setahun (sumber Kemenag, lewat API MyQuran v3) dan simpan ke data/
// Pemakaian: php getdata.php [tahun]      default: tahun depan
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Jalankan lewat command line.'); }
require __DIR__ . '/jadwal.php';
date_default_timezone_set('Asia/Jakarta');

const API = 'https://api.myquran.com/v3';

function ambil(string $path): array {
    for ($i = 1; $i <= 6; $i++) {
        $isi = @file_get_contents(API . $path, false, stream_context_create(['http' => ['timeout' => 30]]));
        $json = $isi === false ? null : json_decode($isi, true);
        if (!empty($json['status']) && !empty($json['data'])) return $json['data'];
        sleep($i * 10); // termasuk bila terkena batas request API
    }
    throw new RuntimeException("Gagal mengambil {$path}");
}

function formatTanggal(string $tgl): string {
    $hari = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $d = new DateTimeImmutable($tgl);
    return $hari[(int)$d->format('w')] . ', ' . $d->format('j') . ' ' . $bulan[$d->format('n') - 1] . ' ' . $d->format('Y');
}

try {
    $tahun = (int)($argv[1] ?? 0) ?: (int)date('Y') + 1;

    $kota = array_values(array_filter(ambil('/sholat/kabkota/cari/' . rawurlencode(strtolower(str_replace('KOTA ', '', KOTA)))),
        fn($k) => $k['lokasi'] === KOTA));
    if (!$kota) throw new RuntimeException('Kota tidak ditemukan: ' . KOTA);
    $id = $kota[0]['id'];

    $daerah = '';
    $perBulan = [];
    for ($b = 1; $b <= 12; $b++) {
        $data = ambil(sprintf('/sholat/jadwal/%s/%d-%02d?tz=Asia/Jakarta', $id, $tahun, $b));
        $daerah = $data['prov'];
        $schedule = [];
        foreach ($data['jadwal'] as $tgl => $j) {
            $j['tanggal'] = formatTanggal($tgl);
            $j['date'] = $tgl;
            // Contoh dari API: "Jumat, 23 Rajab 1448 H"
            $j['hijri'] = preg_replace('/^[^,]+,\s*/', '', ambil("/cal/hijr/{$tgl}")['hijr']['today']);
            $schedule[] = $j;
            usleep(300000);
        }
        $perBulan[] = ['month' => $b, 'schedule' => $schedule];
        echo "{$tahun}-{$b}: " . count($schedule) . " hari\n";
    }

    // Validasi setelah ditulis; bila tidak lengkap, kembalikan file lama
    $file = fileJadwal($tahun);
    $lama = is_file($file) ? file_get_contents($file) : null;
    file_put_contents($file, json_encode([
        'status' => true,
        'request' => ['path' => "/v3/sholat/jadwal/{$id}/{$tahun}"],
        'data' => ['id' => $id, 'lokasi' => KOTA, 'daerah' => $daerah, 'jadwal' => [$tahun => koreksiHijriah($perBulan)]],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    try {
        bacaTahun($tahun);
    } catch (Throwable $e) {
        $lama === null ? unlink($file) : file_put_contents($file, $lama);
        throw $e;
    }
    echo "Tersimpan: {$file}\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
