<?php
// Buat RSS jadwal sholat Surabaya dari data setahun di folder data/. Isi feed: satu jadwal.
// Sebelum 18:00 WIB = jadwal hari ini, mulai 18:00 = jadwal besok.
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

function rss(array $j, string $pubDate): string {
    [$situs, $feed] = alamat();
    $isi = isi($j);
    // Judul, link, dan guid unik per tanggal: tiap pembaca/bot mengenali item baru dengan cara berbeda
    $item = "<item>
    <title>Jadwal Sholat Surabaya - {$j['tanggal']}</title>
    <link>{$situs}#{$j['date']}</link>
    <guid isPermaLink=\"false\">jadwal-sholat-surabaya-{$j['date']}</guid>
    <pubDate>{$pubDate}</pubDate>
    <dc:creator>Xilver Kamui</dc:creator>
    <description><![CDATA[{$isi}]]></description>
    <content:encoded><![CDATA[{$isi}]]></content:encoded>
</item>
";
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
    $target = $kini->modify((int)$kini->format('G') >= 18 ? '+1 day' : '+0 day');
    $jadwal = bacaTahun((int)$target->format('Y'))[$target->format('Y-m-d')];

    if ($cli) {
        // Jadwal yang sama sudah terbit: pertahankan pubDate-nya, supaya menjalankan ulang tidak mengubah apa pun
        $lama = isset($argv[1]) && is_file($argv[1]) ? file_get_contents($argv[1]) : '';
        $sama = str_contains($lama, "jadwal-sholat-surabaya-{$jadwal['date']}<") && preg_match('~<pubDate>(.*?)</pubDate>~', $lama, $m);
        $xml = rss($jadwal, $sama ? $m[1] : $kini->format(DATE_RSS));
        isset($argv[1]) ? file_put_contents($argv[1], $xml) : print($xml);
    } elseif (($_GET['output'] ?? '') === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<html><body>' . isi($jadwal) . '</body></html>';
    } else {
        header('Content-Type: application/rss+xml; charset=utf-8');
        // Tetap per tanggal: awal hari ini, atau 18:00 hari ini untuk jadwal besok
        echo rss($jadwal, $kini->setTime((int)$kini->format('G') >= 18 ? 18 : 0, 0)->format(DATE_RSS));
    }
} catch (Throwable $e) {
    if (!$cli) { http_response_code(500); exit('Jadwal tidak tersedia'); }
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1); // file output lama tidak disentuh
}
