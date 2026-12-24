<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/** /reports/ — a row per client folder (a card on phones). $ctx: title, description, clients */
$css = '/_ds/css/public/reports-clients.css';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $e(str_replace('*', '', $ctx['title'])) ?> – Alex M. Chong</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&amp;family=Instrument+Serif:ital@0;1&amp;display=block">
  <link rel="stylesheet" href="<?= $css . asset_ver($css) ?>">
  <link rel="icon" type="image/png" href="/_layout/favicon<?= APP_ENV === 'staging' ? '-stage' : '' ?>.png">
</head>
<body>
<header>
  <a class="back" href="/">&larr; alexmchong.ca</a>
  <h1><?= render_title_emphasis($ctx['title']) ?></h1>
  <?php if ($ctx['description'] !== ''): ?><p class="intro"><?= $e($ctx['description']) ?></p><?php endif; ?>
</header>
<main>
  <ul class="clients">
    <?php foreach ($ctx['clients'] as $i => $client): $since = DateTime::createFromFormat('!Y-m-d', $client['since']); ?>
    <li class="client" style="--i:<?= min($i, 10) ?>">
      <h2><?php if ($client['logo'] !== ''): ?><img src="<?= $e($client['logo']) ?>" alt="<?= $e($client['name']) ?>"><?php else: ?><?= $e($client['name']) ?><?php endif; ?></h2>
      <dl>
        <div><?php if ($since): ?><dt>Client since</dt><dd><?= $since->format('M j, Y') ?></dd><?php endif; ?></div>
        <div><dt>Reports</dt><dd><?= count(reports_list($client['slug'])) ?></dd></div>
      </dl>
      <a href="/reports/<?= $e($client['slug']) ?>/">View reports<span aria-hidden="true">&rarr;</span></a>
    </li>
    <?php endforeach; ?>
  </ul>
</main>
</body>
</html>
