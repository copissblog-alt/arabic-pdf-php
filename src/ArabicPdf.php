<?php
declare(strict_types=1);

namespace Qeeid\ArabicPdf;

/**
 * Arabic PDFs from PHP, two ways:
 *  - invoice(): TCPDF, pure PHP — works on shared hosting. It shapes Arabic by swapping letters
 *    for "presentation forms", so the font MUST contain them (coverage() checks; web-font
 *    subsets usually don't, and you get empty boxes).
 *  - chromium(): any HTML + CSS printed by headless Chromium — exact browser shaping, but needs
 *    a server where you can install Chromium; about 3 s per file vs 0.2 s for TCPDF.
 */
final class ArabicPdf
{
    public function __construct(
        private string $regular = __DIR__ . '/../fonts/IBMPlexSansArabic-Regular.ttf',
        private string $bold = __DIR__ . '/../fonts/IBMPlexSansArabic-Bold.ttf',
        private ?string $fontDir = null,
    ) {
        $this->fontDir ??= sys_get_temp_dir() . '/arabic-pdf-fonts/';
        $this->fontDir = rtrim($this->fontDir, '/') . '/';
    }

    /**
     * How many of the Arabic presentation forms TCPDF needs are in this font.
     * @return array{forms:int, of:int, ok:bool}
     */
    public static function coverage(string $ttf): array
    {
        self::loadTcpdf();
        $dir = sys_get_temp_dir() . '/arabic-pdf-cov-' . md5($ttf) . '/';
        @mkdir($dir, 0775, true);
        set_error_handler(fn () => true);                  // TCPDF warns on some web-font subsets
        try {
            $name = \TCPDF_FONTS::addTTFfont($ttf, 'TrueTypeUnicode', '', 32, $dir);
        } finally {
            restore_error_handler();
        }
        if ($name === false) {
            return ['forms' => 0, 'of' => 0, 'ok' => false];
        }
        $cw = [];
        (function (string $f) use (&$cw) { include $f; })($dir . $name . '.php');
        $need = [];
        foreach (range(0x0621, 0x064A) as $c) {                 // basic letters -> their forms
            foreach (\TCPDF_FONT_DATA::$uni_arabicsubst[$c] ?? [] as $form) {
                $need[$form] = true;
            }
        }
        $have = count(array_intersect_key($need, $cw));
        return ['forms' => $have, 'of' => count($need), 'ok' => $have === count($need)];
    }

    /**
     * Simplified tax invoice.
     * @param array{number:string, date:string, seller:string, vat?:string, buyer?:string,
     *              items:list<array{0:string,1:int|float,2:int|float}>, vat_rate?:float, qr?:string, note?:string} $inv
     *        items: [name, quantity, unit price before VAT]; qr: ZATCA base64 text (see zatca-qr-tlv)
     */
    public function invoice(array $inv, string $out): string
    {
        self::loadTcpdf();
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->setRTL(true);                                // page and tables start from the right
        $pdf->SetCreator('arabic-pdf-php');
        $pdf->SetTitle('فاتورة ' . $inv['number']);
        $reg = $this->font($this->regular);
        $bold = $this->font($this->bold);
        $pdf->AddFont($reg, '', $this->fontDir . "$reg.php");
        $pdf->AddFont($reg, 'B', $this->fontDir . "$bold.php");   // <h2>, <th>, <b> ask for 'B'
        $pdf->SetFont($reg, '', 11);
        $pdf->AddPage();

        $rate = $inv['vat_rate'] ?? 0.15;
        $e = fn ($s) => htmlspecialchars(self::isolateLtr((string) $s), ENT_QUOTES);
        $m = fn ($n) => number_format((float) $n, 2, '.', ',');
        $sub = 0.0;
        $rows = '';
        foreach ($inv['items'] as $i => [$name, $qty, $price]) {
            $line = $qty * $price;
            $sub += $line;
            $rows .= '<tr><td width="8%">' . ($i + 1) . '</td><td width="44%">' . $e($name) . '</td><td width="12%">'
                . $e($qty) . '</td><td width="16%">' . $m($price) . '</td><td width="20%">' . $m($line) . '</td></tr>';
        }
        $vat = round($sub * $rate, 2);
        $total = $sub + $vat;
        $html = '<h2>فاتورة ضريبية مبسطة</h2>'
            . '<table cellpadding="3"><tr><td width="50%"><b>رقم الفاتورة:</b> ' . $e($inv['number']) . '</td>'
            . '<td width="50%"><b>التاريخ:</b> ' . $e($inv['date']) . '</td></tr>'
            . '<tr><td><b>البائع:</b> ' . $e($inv['seller']) . '</td><td>'
            . (isset($inv['vat']) ? '<b>الرقم الضريبي:</b> ' . $e($inv['vat']) : '') . '</td></tr>'
            . (isset($inv['buyer']) ? '<tr><td colspan="2"><b>العميل:</b> ' . $e($inv['buyer']) . '</td></tr>' : '')
            . '</table><br><br>'
            . '<table border="1" cellpadding="5"><tr style="background-color:#e8eef7;font-weight:bold">'
            . '<th width="8%">#</th><th width="44%">الصنف</th><th width="12%">الكمية</th><th width="16%">سعر الوحدة</th><th width="20%">المبلغ (ريال)</th></tr>'
            . $rows . '</table><br><br>'
            . '<table cellpadding="4" width="60%">'
            . '<tr><td width="60%">المجموع قبل الضريبة</td><td width="40%">' . $m($sub) . '</td></tr>'
            . '<tr><td>ضريبة القيمة المضافة ' . round($rate * 100) . '%</td><td>' . $m($vat) . '</td></tr>'
            . '<tr style="font-weight:bold;background-color:#e8eef7"><td>الإجمالي شامل الضريبة</td><td>' . $m($total) . ' ريال</td></tr>'
            . '</table>'
            . (isset($inv['note']) ? '<p>' . $e($inv['note']) . '</p>' : '');
        $pdf->writeHTML($html);
        if (! empty($inv['qr'])) {
            // TCPDF draws QR codes itself; the content is the ZATCA TLV base64 text
            $y = $pdf->GetY() + 8;
            $pdf->setRTL(false);                          // place it by the left margin, in plain coordinates
            $pdf->write2DBarcode($inv['qr'], 'QRCODE,M', 15, $y, 38, 38, ['border' => false, 'padding' => 0], 'N');
            $pdf->setRTL(true);
        }
        $pdf->Output($out, 'F');
        return $out;
    }

    /**
     * HTML (UTF-8, with <html lang="ar" dir="rtl"> and @page CSS) -> PDF with headless Chromium.
     * Fonts must be installed on the server or loaded with @font-face from local files.
     */
    public static function chromium(string $html, string $out, ?string $chrome = null, int $timeout = 60): string
    {
        $chrome ??= getenv('CHROME') ?: (trim((string) shell_exec('command -v chromium || command -v chromium-browser || command -v google-chrome')) ?: 'chromium');
        $dir = sys_get_temp_dir() . '/arabic-pdf-' . bin2hex(random_bytes(6));
        mkdir($dir, 0700);
        try {
            file_put_contents("$dir/in.html", $html);
            $cmd = ['timeout', (string) $timeout, $chrome, '--headless', '--no-sandbox', '--disable-gpu',
                '--no-pdf-header-footer', '--no-first-run', '--disable-background-networking', '--disable-component-update', '--disable-sync', "--user-data-dir=$dir/profile", "--print-to-pdf=$out", "file://$dir/in.html"];
            $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $err = stream_get_contents($pipes[2]);
            stream_get_contents($pipes[1]);
            $code = proc_close($p);
            if ($code !== 0 || ! is_file($out) || filesize($out) === 0) {
                throw new \RuntimeException("Chromium failed (exit $code): " . substr((string) $err, -400));
            }
            return $out;
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    /**
     * TCPDF's bidi writes «PHP 8.3» inside Arabic as «8.3 PHP». Wrapping each run of Latin
     * letters/digits in LRE … PDF (U+202A … U+202C) keeps it in order; TCPDF honours these marks.
     */
    public static function isolateLtr(string $s): string
    {
        if (! preg_match('/\p{Arabic}/u', $s)) {
            return $s;
        }
        return (string) preg_replace('/[A-Za-z0-9][A-Za-z0-9 .,\-_:\/+#%&]*[A-Za-z0-9#%+]|[A-Za-z0-9]/u', "\u{202A}$0\u{202C}", $s);
    }

    /** Render templates/invoice.html.php to HTML for chromium(). */
    public static function invoiceHtml(array $inv): string
    {
        ob_start();
        (function () use ($inv) { require __DIR__ . '/../templates/invoice.html.php'; })();
        return (string) ob_get_clean();
    }

    private function font(string $ttf): string
    {
        if (! is_dir($this->fontDir)) {
            mkdir($this->fontDir, 0775, true);
        }
        $name = \TCPDF_FONTS::addTTFfont($ttf, 'TrueTypeUnicode', '', 32, $this->fontDir);
        if ($name === false) {
            throw new \RuntimeException("TCPDF could not read $ttf");
        }
        return $name;
    }

    private static function loadTcpdf(): void
    {
        if (class_exists(\TCPDF::class)) {
            return;
        }
        foreach ([__DIR__ . '/../vendor/autoload.php', getenv('TCPDF_PATH') ?: '', '/usr/share/php/tcpdf/tcpdf.php'] as $f) {
            if ($f !== '' && is_file($f)) {
                require_once $f;
                if (class_exists(\TCPDF::class)) {
                    return;
                }
            }
        }
        throw new \RuntimeException('TCPDF not found: run "composer install"');
    }
}
