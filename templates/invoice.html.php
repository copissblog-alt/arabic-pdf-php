<?php
/** @var array $inv */
$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
$m = fn ($n) => number_format((float) $n, 2, '.', ',');
$rate = $inv['vat_rate'] ?? 0.15;
$sub = 0.0;
foreach ($inv['items'] as [, $q, $p]) { $sub += $q * $p; }
$vat = round($sub * $rate, 2);
$font = 'file://' . realpath(__DIR__ . '/../fonts');
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<style>
  @font-face { font-family: Plex; src: url("<?= $font ?>/IBMPlexSansArabic-Regular.ttf"); font-weight: 400; }
  @font-face { font-family: Plex; src: url("<?= $font ?>/IBMPlexSansArabic-Bold.ttf"); font-weight: 700; }
  @page { size: A4; margin: 15mm; }
  body { font-family: Plex, sans-serif; font-size: 11pt; color: #111; }
  h2 { margin: 0 0 12px; }
  .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #999; padding: 6px 8px; text-align: start; }
  th { background: #e8eef7; }
  td.n { font-variant-numeric: tabular-nums; }
  .totals { width: 60%; margin-top: 16px; }
  .totals td { border: 0; border-bottom: 1px solid #ddd; }
  .totals tr:last-child td { font-weight: 700; background: #e8eef7; }
  bdi { unicode-bidi: isolate; }
</style>
</head>
<body>
<h2>فاتورة ضريبية مبسطة</h2>
<div class="meta">
  <div><b>رقم الفاتورة:</b> <?= $e($inv['number']) ?></div>
  <div><b>التاريخ:</b> <bdi dir="ltr"><?= $e($inv['date']) ?></bdi></div>
  <div><b>البائع:</b> <?= $e($inv['seller']) ?></div>
  <div><?php if (isset($inv['vat'])): ?><b>الرقم الضريبي:</b> <?= $e($inv['vat']) ?><?php endif ?></div>
</div>
<table>
  <tr><th>#</th><th>الصنف</th><th>الكمية</th><th>سعر الوحدة</th><th>المبلغ (ريال)</th></tr>
  <?php foreach ($inv['items'] as $i => [$name, $q, $p]): ?>
  <tr><td><?= $i + 1 ?></td><td><?= $e($name) ?></td><td class="n"><?= $e($q) ?></td><td class="n"><?= $m($p) ?></td><td class="n"><?= $m($q * $p) ?></td></tr>
  <?php endforeach ?>
</table>
<table class="totals">
  <tr><td>المجموع قبل الضريبة</td><td class="n"><?= $m($sub) ?></td></tr>
  <tr><td>ضريبة القيمة المضافة <?= round($rate * 100) ?>%</td><td class="n"><?= $m($vat) ?></td></tr>
  <tr><td>الإجمالي شامل الضريبة</td><td class="n"><?= $m($sub + $vat) ?> ريال</td></tr>
</table>
<?php if (isset($inv['note'])): ?><p><?= $e($inv['note']) ?></p><?php endif ?>
</body>
</html>
