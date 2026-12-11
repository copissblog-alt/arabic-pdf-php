<?php
declare(strict_types=1);
require __DIR__ . '/../src/ArabicPdf.php';
use Qeeid\ArabicPdf\ArabicPdf;

$pass = 0; $fail = 0;
function ok(bool $c, string $m): void { global $pass, $fail; if ($c) { $pass++; } else { $fail++; echo "FAIL: $m\n"; } }

// fonts: the bundled full font has every form TCPDF needs; a web-font subset does not
$plex = ArabicPdf::coverage(__DIR__ . '/../fonts/IBMPlexSansArabic-Regular.ttf');
$taj = ArabicPdf::coverage(__DIR__ . '/fonts/tajawal-arabic-400-normal.ttf');
ok($plex['ok'], "Plex forms {$plex['forms']}/{$plex['of']}");
ok(! $taj['ok'], "Tajawal web subset forms {$taj['forms']}/{$taj['of']} (empty boxes in TCPDF)");

ok(ArabicPdf::isolateLtr('اشتراك PHP 8.3') === "اشتراك \u{202A}PHP 8.3\u{202C}", 'isolate LTR run');
ok(ArabicPdf::isolateLtr('PHP 8.3') === 'PHP 8.3', 'pure Latin untouched');

$tmp = sys_get_temp_dir() . '/arabic-pdf-test-' . getmypid();
@mkdir($tmp);
$inv = ['number' => '1024', 'date' => '2026-12-10', 'seller' => 'مؤسسة قيد للتقنية', 'vat' => '399999999900003',
    'items' => [['اشتراك دورة PHP 8.3', 1, 100], ['استضافة شهرية', 2, 50]], 'qr' => 'ASDZhdik2LPYs9ipINmC2YrYryDZhNmE2KrZgtmG2YrYqQIPMzk5OTk5OTk5OTAwMDAzAxQyMDI2LTEyLTEwVDA5OjMwOjAwWgQGMjMwLjAwBQUzMC4wMA=='];
$t = microtime(true);
(new ArabicPdf())->invoice($inv, "$tmp/t.pdf");
$dt = microtime(true) - $t;
ok(filesize("$tmp/t.pdf") > 10000, 'TCPDF invoice written (' . round(filesize("$tmp/t.pdf") / 1024) . ' KB, ' . round($dt, 2) . ' s)');
if (trim((string) shell_exec('command -v pdftotext'))) {
    $txt = Normalizer::normalize((string) shell_exec('pdftotext ' . escapeshellarg("$tmp/t.pdf") . ' -'), Normalizer::FORM_KC);
    ok(str_contains($txt, '230.00') && str_contains($txt, '30.00') && str_contains($txt, '200.00'), 'totals: 200 + 15% = 230');
    ok(str_contains($txt, 'فاتورة'), 'Arabic text extractable');
}
if (trim((string) shell_exec('command -v zbarimg')) && trim((string) shell_exec('command -v pdftoppm'))) {
    shell_exec('pdftoppm -r 100 -png -f 1 -l 1 ' . escapeshellarg("$tmp/t.pdf") . ' ' . escapeshellarg("$tmp/p"));
    $qr = trim((string) shell_exec('zbarimg -q --raw ' . escapeshellarg("$tmp/p-1.png") . ' 2>/dev/null'));
    ok($qr === $inv['qr'], 'QR on the page reads back');
}
$chrome = getenv('CHROME') ?: trim((string) shell_exec('command -v chromium || command -v chromium-browser || command -v google-chrome'));
if ($chrome) {
    ArabicPdf::chromium(ArabicPdf::invoiceHtml($inv), "$tmp/c.pdf", $chrome);
    $txt = (string) shell_exec('pdftotext ' . escapeshellarg("$tmp/c.pdf") . ' -');
    ok(str_contains($txt, '230.00') && str_contains($txt, '399999999900003'), 'Chromium invoice');
} else {
    echo "(Chromium not found: skipped)\n";
}
exec('rm -rf ' . escapeshellarg($tmp));
echo "passed $pass, failed $fail\n";
exit($fail ? 1 : 0);
