<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/** /reports/ — a card or row per client folder. $ctx: title, description, clients */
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
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&amp;family=Instrument+Serif:ital@0;1&amp;display=swap">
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
  <div class="layout-toggle" role="group" aria-label="Layout">
    <button type="button" data-layout="cards" aria-pressed="true">Cards</button>
    <button type="button" data-layout="rows" aria-pressed="false">Rows</button>
  </div>
  <ul class="clients cards" id="clients">
    <?php foreach ($ctx['clients'] as $client): $since = DateTime::createFromFormat('!Y-m-d', $client['since']); ?>
    <li class="client">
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
<script>
/* Layout toggle. Inline so a remembered choice applies before first paint. */
(() => {
  const list = document.getElementById('clients');
  const buttons = document.querySelectorAll('.layout-toggle button');
  const show = (layout) => {
    list.className = 'clients ' + layout;
    buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.layout === layout)));
  };
  let saved = null;
  try { saved = localStorage.getItem('reports-layout'); } catch { /* storage blocked */ }
  if (saved === 'rows') show('rows');
  buttons.forEach((b) => b.addEventListener('click', () => {
    show(b.dataset.layout);
    try { localStorage.setItem('reports-layout', b.dataset.layout); } catch { /* storage blocked */ }
  }));
})();
</script>
</body>
</html>
