<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/** /reports/ — a card per client, in the labs.alexmchong.ca style. $ctx: clients */
$css = '/_ds/css/public/reports-clients.css';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Client Reports – Alex M. Chong</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&amp;family=Instrument+Serif:ital@0;1&amp;display=swap">
  <link rel="stylesheet" href="<?= $css . asset_ver($css) ?>">
  <link rel="icon" type="image/png" href="/_layout/favicon<?= APP_ENV === 'staging' ? '-stage' : '' ?>.png">
</head>
<body>
<header class="header">
  <a class="header-eyebrow" href="/">&larr; alexmchong.ca</a>
  <h1>Client <em>Reports</em></h1>
  <p class="header-intro">Reports prepared for clients by Alex M. Chong.</p>
</header>
<main class="grid">
  <?php foreach ($ctx['clients'] as $client):
      $count = count(reports_list($client['slug']));
      $since = DateTime::createFromFormat('!Y-m-d', $client['since']);
  ?>
  <article class="card">
    <h2 class="card-title"><?php if ($client['logo'] !== ''): ?><img src="<?= $e($client['logo']) ?>" alt="<?= $e($client['name']) ?>"><?php else: ?><?= $e($client['name']) ?><?php endif; ?></h2>
    <p class="card-desc"><?= $count . ($count === 1 ? ' report' : ' reports') ?></p>
    <?php if ($since): ?><p class="card-date">Client since <?= $since->format('M j, Y') ?></p><?php endif; ?>
    <a class="launch-btn" href="/reports/<?= $e($client['slug']) ?>/">View reports</a>
  </article>
  <?php endforeach; ?>
</main>
</body>
</html>
