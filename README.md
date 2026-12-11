# فاتورة PDF عربية من PHP دون حروف مقطعة

تكتب فاتورة بالعربية في PHP وتحوّلها إلى PDF، فتخرج الحروف منفصلة، أو معكوسة، أو رموزاً مثل «Ù•Ø§Ø». ملف PDF لا يعرف شيئاً عن العربية، وعلى المكتبة التي تكتبه أن تختار شكل كل حرف حسب موقعه، وأن ترتب الكلمات من اليمين مع الأرقام والإنجليزية في وسطها.

هذا المستودع يفعلها بطريقتين مجربتين، ومعه فحص للخط قبل أن تعتمده.

| TCPDF (PHP وحدها) | Chromium |
|---|---|
| ![](docs/invoice-tcpdf.png) | ![](docs/invoice-chromium.png) |

الشرح الكامل ومقارنة FPDF وwkhtmltopdf: https://qeeid.com/arabic-pdf-php-tcpdf-chromium-disconnected-letters/

## أي طريقة؟

| | TCPDF | Chromium |
|---|---|---|
| يعمل على الاستضافة المشتركة | نعم (PHP خالصة) | لا، يحتاج سيرفراً تثبّت عليه Chromium |
| التصميم | HTML محدود في TCPDF | أي HTML وCSS |
| الزمن للملف | أقل من 0.4 ثانية | نحو 0.7–3 ثوانٍ (متصفح كامل) |
| الخط | يجب أن يحمل «أشكال العرض» | أي خط |

ولا تستعمل FPDF للعربية (لا يدعم UTF-8)، ولا wkhtmltopdf (قصّ أول الجملة المختلطة وتداخلت الأرقام، وتطويره متوقف).

## الاستعمال

```bash
composer install            # TCPDF
```

```php
require 'vendor/autoload.php';
use Qeeid\ArabicPdf\ArabicPdf;

$inv = [
    'number' => '1024', 'date' => '2026-12-10',
    'seller' => 'مؤسسة قيد للتقنية', 'vat' => '399999999900003',
    'items'  => [['اشتراك دورة PHP 8.3', 1, 100.00], ['استضافة شهرية (VPS)', 2, 50.00]],  // [الصنف، الكمية، السعر قبل الضريبة]
    'qr'     => $zatcaQrText,      // اختياري: نص QR الفاتورة من zatca-qr-tlv
];

(new ArabicPdf())->invoice($inv, 'invoice.pdf');                          // TCPDF
ArabicPdf::chromium(ArabicPdf::invoiceHtml($inv), 'invoice.pdf');         // Chromium (القالب في templates/)
```

وجرّب الاثنين: `php examples/invoice.php`.

## لماذا فشل خط الموقع في TCPDF؟

TCPDF لا يشكّل الحروف بقواعد الخط كما يفعل المتصفح، بل يستبدل كل حرف بحرف من مجموعة Arabic Presentation Forms. فإن لم يكن الشكل موجوداً في ملف الخط ظهر مربع فارغ. وملفات خطوط الويب المقسَّمة لا تحمل هذه الأشكال، فهي مصممة للمتصفح. افحص خطك:

```php
ArabicPdf::coverage('IBMPlexSansArabic-Regular.ttf');   // ['forms' => 119, 'of' => 119, 'ok' => true]
ArabicPdf::coverage('tajawal-arabic-400-normal.ttf');   // ['forms' => 83, 'of' => 119, 'ok' => false]  ملف fontsource المقسَّم
```

خذ نسخة الخط الكاملة من مصدرها الأصلي، لا ملف woff2 الذي في موقعك. والخط المرفق (IBM Plex Sans Arabic) كامل.

## تفاصيل أصلحناها

- **`setRTL(true)`:** الصفحة والجدول يبدآن من اليمين.
- **الخط العريض:** `<h2>` و`<th>` تطلب نمط `B`، وبدون تعريفه يتوقف TCPDF بخطأ «Could not include font definition file». المكتبة تعرّف النمطين.
- **«PHP 8.3» داخل العربية:** TCPDF وحده يكتبها «8.3 PHP». المكتبة تحيط المقاطع اللاتينية بعلامتي LRE/PDF، وTCPDF يحترمهما.
- **رمز QR:** يرسمه TCPDF نفسه بلا مكتبة إضافية، والاختبار يقرؤه من الصفحة بـ zbarimg.
- **Chromium:** ملف شخصي مؤقت لكل تشغيل، و`timeout`، وبلا اتصالات خلفية.

## الاختبارات

```bash
php tests/run.php    # فحص الخطين، الفاتورة، المجاميع، قراءة QR، وChromium إن وُجد (CHROME=/path/to/chrome)
```

## الترخيص

الكود: MIT. الخطوط: SIL Open Font License (`fonts/OFL.txt` لخط IBM Plex Sans Arabic، و`tests/fonts/OFL-Tajawal.txt`). وTCPDF تُثبَّت عبر Composer برخصتها (LGPL-3.0).
