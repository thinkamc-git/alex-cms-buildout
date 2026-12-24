<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/**
 * Report index. $ctx: client + reports for one client, or client=null +
 * clients for the owner's overview. Both render the same card.
 */
$client = $ctx['client'];
if ($client === null) {
    $eyebrow = 'All clients';
    $heading = 'Reports';
    $cards   = array_map(static fn(array $c): array => [
        'url'         => '/reports/' . $c['slug'] . '/',
        'title'       => $c['name'],
        'description' => count(reports_list($c['slug'])) . ' published',
        'date'        => '',
        'tags'        => [],
    ], $ctx['clients']);
} else {
    $eyebrow = $client['name'];
    $heading = $client['heading'];
    $cards   = $ctx['reports'];
}
$pageTitle = $client === null ? 'Reports' : $client['name'] . ' reports';
require __DIR__ . '/partials/reports-head.php';
?>
<body class="reports-index">
<main class="index-page">
  <header class="index-page-header">
    <div class="index-eyebrow"><?= $e($eyebrow) ?></div>
    <h1 class="index-title"><?= $e($heading) ?></h1>
  </header>
  <?php if ($cards === []): ?>
    <p class="index-empty">Nothing here yet.</p>
  <?php else: ?>
  <div class="index-grid cards-grid">
    <?php foreach ($cards as $card): ?>
    <article class="card card--report">
      <div class="card-body">
        <?php if ($card['date'] !== ''): ?><div class="report-date"><?= $e($card['date']) ?></div><?php endif; ?>
        <h2 class="report-title"><a class="card-link" href="<?= $e($card['url']) ?>"><?= $e($card['title']) ?></a></h2>
        <?php if ($card['description'] !== ''): ?><p class="report-description"><?= $e($card['description']) ?></p><?php endif; ?>
        <?php if ($card['tags'] !== []): ?><div class="report-tags"><?= $e(implode(' · ', $card['tags'])) ?></div><?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
</body>
</html>
