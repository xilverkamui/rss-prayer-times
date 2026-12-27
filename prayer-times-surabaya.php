<?php
// Buat RSS jadwal sholat Surabaya untuk hari ini dan besok dari data setahun di folder data/
// CLI : php prayer-times-surabaya.php output/prayer_times_surabaya.xml [YYYY-MM-DD]
// Web : prayer-times-surabaya.php (RSS) atau prayer-times-surabaya.php?output=html
require __DIR__ . '/jadwal.php';
date_default_timezone_set('Asia/Jakarta');

const REPO = 'https://github.com/xilverkamui/rss-prayer-times';
const FEED = 'https://raw.githubusercontent.com/xilverkamui/rss-prayer-times/main/output/prayer_times_surabaya.xml';

function isi(array $j): string {
    return "
<strong>{$j['tanggal']}</strong><br>
<strong>{$j['hijri']}</strong><br>
Imsak &nbsp; &nbsp;: {$j['imsak']}<br>
Subuh &nbsp; &nbsp;: {$j['subuh']}<br>
Dhuhur &nbsp;: {$j['dzuhur']}<br>
Ashar &nbsp; &nbsp; &nbsp;: {$j['ashar']}<br>
Maghrib : {$j['maghrib']}<br>
Isya &nbsp; &nbsp; &nbsp; &nbsp; : {$j['isya']}<br><br>

Ayo sholat berjamaah !";
}

function rss(array $daftar): string {
    $items = '';
    foreach ($daftar as $j) {
        // pubDate tetap (awal hari sebelumnya), supaya hasil sama walau dijalankan berkali-kali
        $pubDate = (new DateTimeImmutable($j['date'] . ' 00:00'))->modify('-1 day')->format(DATE_RSS);
        $isi = isi($j);
        $items .= "<item>
    <title>Jadwal Sholat Surabaya - {$j['tanggal']}</title>
    <link>" . REPO . "</link>
    <guid isPermaLink=\"false\">jadwal-sholat-surabaya-{$j['date']}</guid>
    <pubDate>{$pubDate}</pubDate>
    <dc:creator>Xilver Kamui</dc:creator>
    <description><![CDATA[{$isi}]]></description>
    <content:encoded><![CDATA[{$isi}]]></content:encoded>
</item>
";
    }
    return '<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
    xmlns:atom="http://www.w3.org/2005/Atom"
    xmlns:content="http://purl.org/rss/1.0/modules/content/"
    xmlns:dc="http://purl.org/dc/elements/1.1/"
    xmlns:creativeCommons="http://backend.userland.com/creativeCommonsRssModule"
>
<channel>
<title>Jadwal Waktu Sholat Kota Surabaya</title>
<atom:link href="' . FEED . '" rel="self" type="application/rss+xml" />
<link>' . REPO . '</link>
<description>Jadwal Waktu Sholat Kota Surabaya (sumber: Kemenag)</description>
<language>id-ID</language>
<creativeCommons:license>http://creativecommons.org/licenses/by-nc-sa/3.0/</creativeCommons:license>
' . $items . '</channel>
</rss>
';
}

$cli = PHP_SAPI === 'cli';
try {
    $hariIni = new DateTimeImmutable($cli ? ($argv[2] ?? 'today') : 'today');
    $daftar = [];
    foreach ([$hariIni->modify('+1 day'), $hariIni] as $d) { // terbaru di atas
        $daftar[] = bacaTahun((int)$d->format('Y'))[$d->format('Y-m-d')];
    }
    if ($cli) {
        $xml = rss($daftar);
        isset($argv[1]) ? file_put_contents($argv[1], $xml) : print($xml);
    } elseif (($_GET['output'] ?? '') === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<html><body>' . isi($daftar[1]) . '</body></html>';
    } else {
        header('Content-Type: application/rss+xml; charset=utf-8');
        echo rss($daftar);
    }
} catch (Throwable $e) {
    if (!$cli) { http_response_code(500); exit('Jadwal tidak tersedia'); }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1); // file output lama tidak disentuh
}
