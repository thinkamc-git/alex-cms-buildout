<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/**
 * Report index, and the password screen for a direct report link (the same
 * page with one card, already open).
 *
 * $ctx: kicker (optional), heading (*word* renders italic), intro, noun, cards (see partials/report-card.php)
 */
$cards = $ctx['cards'];
$count = count($cards);
$fonts = 'https://fonts.googleapis.com/css2?family=Figtree:wght@400;500&family=Instrument+Serif:ital@0;1&family=Poppins:wght@600;700&display=swap';
$css   = '/_ds/css/public/reports.css';
$js    = '/_ds/js/public/report-card.js';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $e(str_replace('*', '', $ctx['heading'])) ?> – Alex M. Chong</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= $e($fonts) ?>">
  <link rel="stylesheet" href="<?= $css . asset_ver($css) ?>">
  <link rel="icon" type="image/png" href="/_layout/favicon<?= APP_ENV === 'staging' ? '-stage' : '' ?>.png">
  <script src="<?= $js . asset_ver($js) ?>" defer></script>
</head>
<body>
<div class="reports">
  <header class="reports-bar"><a class="reports-brand" href="/">&#10033; Alex M. Chong</a></header>
  <main>
    <div class="reports-head">
      <?php if ($ctx['kicker'] !== ''): ?><p class="reports-kicker"><?= $e($ctx['kicker']) ?></p><?php endif; ?>
      <h1><?= preg_replace('/\*(.+?)\*/', '<em>$1</em>', $e($ctx['heading'])) ?></h1>
      <?php if ($ctx['intro'] !== ''): ?><p class="reports-intro"><?= $e($ctx['intro']) ?></p><?php endif; ?>
    </div>
    <p class="reports-count"><?= $count . ' ' . $e($ctx['noun']) . ($count === 1 ? '' : 's') ?></p>
    <div class="reports-grid">
      <?php foreach ($cards as $card) { require __DIR__ . '/partials/report-card.php'; } ?>
    </div>
  </main>
</div>
</body>
</html>
