<?php
// Buat RSS jadwal sholat Surabaya dari data setahun di folder data/. Isi feed: jadwal hari ini dan besok (WIB).
// CLI : php prayer-times-surabaya.php output/prayer_times_surabaya.xml ["YYYY-MM-DD HH:MM"]
// Web : prayer-times-surabaya.php (RSS) atau prayer-times-surabaya.php?output=html
require __DIR__ . '/jadwal.php';
date_default_timezone_set('Asia/Jakarta');

// Alamat mengikuti tempat script dijalankan: domain hosting, atau repo GitHub Actions
function alamat(): array {
    if (PHP_SAPI !== 'cli') {
        $skema = ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
        $feed = $skema . '://' . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '?');
        return array_map(fn($u) => htmlspecialchars($u, ENT_QUOTES | ENT_XML1), [dirname($feed), $feed]);
    }
    $repo = getenv('GITHUB_REPOSITORY') ?: 'local/' . basename(__DIR__);
    $branch = getenv('GITHUB_REF_NAME') ?: 'main';
    return ["https://github.com/{$repo}", "https://raw.githubusercontent.com/{$repo}/{$branch}/output/prayer_times_surabaya.xml"];
}

function ambil(DateTimeImmutable $d): array {
    return bacaTahun((int)$d->format('Y'))[$d->format('Y-m-d')];
}

// Teks polos untuk <description>: Telegram menolak <br> dan &nbsp;, baris baru cukup \n
function teks(array $j): string {
    return implode("\n", array_filter([$j['tanggal'], hijriah($j['date'])])) . "

Imsak: {$j['imsak']}
Subuh: {$j['subuh']}
Dhuhur: {$j['dzuhur']}
Ashar: {$j['ashar']}
Maghrib: {$j['maghrib']}
Isya: {$j['isya']}

Ayo sholat berjamaah !";
}

// HTML untuk <content:encoded> dan ?output=html
function isi(array $j): string {
    $hijri = hijriah($j['date']);
    $hijri = $hijri ? "\n<strong>{$hijri}</strong><br>" : '';
    return "
<strong>{$j['tanggal']}</strong><br>{$hijri}
Imsak &nbsp; &nbsp;: {$j['imsak']}<br>
Subuh &nbsp; &nbsp;: {$j['subuh']}<br>
Dhuhur &nbsp;: {$j['dzuhur']}<br>
Ashar &nbsp; &nbsp; &nbsp;: {$j['ashar']}<br>
Maghrib : {$j['maghrib']}<br>
Isya &nbsp; &nbsp; &nbsp; &nbsp; : {$j['isya']}<br><br>

Ayo sholat berjamaah !";
}

function item(array $j, string $situs, string $pubDate): string {
    $teks = teks($j);
    $isi = isi($j);
    // Judul, link, dan guid unik per tanggal: tiap pembaca/bot mengenali item baru dengan cara berbeda
    return "<item>
    <title>Jadwal Sholat Surabaya - {$j['tanggal']}</title>
    <link>{$situs}#{$j['date']}</link>
    <guid isPermaLink=\"false\">jadwal-sholat-surabaya-{$j['date']}</guid>
    <pubDate>{$pubDate}</pubDate>
    <dc:creator>Xilver Kamui</dc:creator>
    <description><![CDATA[{$teks}]]></description>
    <content:encoded><![CDATA[{$isi}]]></content:encoded>
</item>
";
}

// $pubDate: fungsi yang mengembalikan waktu terbit untuk satu jadwal
function rss(array $daftar, callable $pubDate): string {
    [$situs, $feed] = alamat();
    $item = implode('', array_map(fn($j) => item($j, $situs, $pubDate($j)), $daftar));
    return '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
    xmlns:atom="http://www.w3.org/2005/Atom"
    xmlns:content="http://purl.org/rss/1.0/modules/content/"
    xmlns:dc="http://purl.org/dc/elements/1.1/"
    xmlns:creativeCommons="http://backend.userland.com/creativeCommonsRssModule"
>
<channel>
<title>Jadwal Waktu Sholat Kota Surabaya</title>
<atom:link href="' . $feed . '" rel="self" type="application/rss+xml" />
<link>' . $situs . '</link>
<description>Jadwal Waktu Sholat Kota Surabaya (sumber: Kemenag)</description>
<language>id-ID</language>
<creativeCommons:license>http://creativecommons.org/licenses/by-nc-sa/3.0/</creativeCommons:license>
' . $item . '</channel>
</rss>
';
}

$cli = PHP_SAPI === 'cli';
try {
    $kini = new DateTimeImmutable($cli ? ($argv[2] ?? 'now') : 'now');
    $hariIni = $kini->setTime(0, 0);
    $daftar = [ambil($hariIni)];
    $gagal = null;
    try {
        array_unshift($daftar, ambil($hariIni->modify('+1 day'))); // terbaru di atas
    } catch (Throwable $e) {
        $gagal = $e; // mis. data tahun depan belum ada: jadwal hari ini tetap terbit
    }

    if ($cli) {
        // Jadwal yang sudah terbit mempertahankan pubDate-nya, supaya menjalankan ulang tidak mengubah apa pun
        $lama = isset($argv[1]) && is_file($argv[1]) ? file_get_contents($argv[1]) : '';
        $xml = rss($daftar, fn($j) => preg_match("~jadwal-sholat-surabaya-{$j['date']}</guid>\s*<pubDate>(.*?)</pubDate>~", $lama, $m)
            ? $m[1] : $kini->format(DATE_RSS));
        isset($argv[1]) ? file_put_contents($argv[1], $xml) : print($xml);
        if ($gagal) throw $gagal; // tandai gagal supaya ketahuan di tab Actions
    } elseif (($_GET['output'] ?? '') === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<html><body>' . implode('<hr>', array_map('isi', array_reverse($daftar))) . '</body></html>';
    } else {
        header('Content-Type: application/rss+xml; charset=utf-8');
        // Tetap per tanggal: tiap jadwal terbit sehari sebelumnya pukul 00:00
        echo rss($daftar, fn($j) => (new DateTimeImmutable($j['date']))->modify('-1 day')->format(DATE_RSS));
    }
} catch (Throwable $e) {
    if (!$cli) { http_response_code(500); exit('Jadwal tidak tersedia'); }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1); // bila jadwal hari ini tidak ada, file output lama tidak disentuh
}
