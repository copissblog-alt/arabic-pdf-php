<?php
// php examples/invoice.php   -> invoice-tcpdf.pdf (and invoice-chromium.pdf if Chromium is installed)
require __DIR__ . '/../src/ArabicPdf.php';
use Qeeid\ArabicPdf\ArabicPdf;

$inv = [
    'number' => '1024',
    'date' => '2026-12-10',
    'seller' => 'مؤسسة قيد للتقنية',
    'vat' => '399999999900003',
    'items' => [['اشتراك دورة PHP 8.3', 1, 100.00], ['استضافة شهرية (VPS)', 2, 50.00]],
    'note' => 'الدفع عبر بوابة Moyasar، شكراً لتعاملكم.',
    // ZATCA QR text, e.g. from https://github.com/copissblog-alt/zatca-qr-tlv
    'qr' => 'ASDZhdik2LPYs9ipINmC2YrYryDZhNmE2KrZgtmG2YrYqQIPMzk5OTk5OTk5OTAwMDAzAxQyMDI2LTEyLTEwVDA5OjMwOjAwWgQGMjMwLjAwBQUzMC4wMA==',
];
$t = microtime(true);
(new ArabicPdf())->invoice($inv, __DIR__ . '/invoice-tcpdf.pdf');
printf("TCPDF     %.2f s\n", microtime(true) - $t);
try {
    $t = microtime(true);
    ArabicPdf::chromium(ArabicPdf::invoiceHtml($inv), __DIR__ . '/invoice-chromium.pdf');
    printf("Chromium  %.2f s\n", microtime(true) - $t);
} catch (RuntimeException $e) {
    echo 'Chromium skipped: ', $e->getMessage(), "\n";
}
