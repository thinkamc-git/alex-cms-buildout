<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/**
 * Report index, and the password screen for a direct report link (the same
 * page with one card, already open).
 *
 * $ctx: client (see reports_client()), cards (see partials/report-card.php)
 */
$client = $ctx['client'];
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
  <title><?= $e(str_replace('*', '', $client['title'])) ?> – Alex M. Chong</title>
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
      <h1><?= render_title_emphasis($client['title']) ?></h1>
      <?php if ($client['description'] !== ''): ?><p class="reports-intro"><?= $e($client['description']) ?></p><?php endif; ?>
    </div>
    <p class="reports-count"><?= $count . ($count === 1 ? ' report' : ' reports') ?></p>
    <div class="reports-grid">
      <?php foreach ($cards as $i => $card) { require __DIR__ . '/partials/report-card.php'; } ?>
    </div>
  </main>
</div>
</body>
</html>
