<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/**
 * One card. $card: url, title, logo (image shown instead of title), description, date, draft, prepared_for,
 * prepared_by, note (beside the button), compact, action, locked, open, error.
 *
 * The button is a plain link, so an unlocked card needs no JavaScript. On a
 * locked card, report-card.js unfolds the password form in place instead.
 */
$id    = 'report-' . $card['slug'];
$open  = $card['open'];
$error = $card['error'];
?>
<article class="report-card<?= $card['compact'] ? ' is-compact' : '' ?><?= $open ? ' is-open' : '' ?><?= $error !== '' ? ' is-error' : '' ?>" aria-labelledby="<?= $id ?>-title">
  <div class="report-card-main">
    <?php if ($card['date'] !== '' || $card['draft']): ?>
    <div class="report-card-top">
      <span><?= $e($card['date']) ?></span>
      <?php if ($card['draft']): ?><span class="report-card-draft">Draft</span><?php endif; ?>
    </div>
    <?php endif; ?>
    <h2 id="<?= $id ?>-title"><?php if ($card['logo'] !== ''): ?><img class="report-card-logo" src="<?= $e($card['logo']) ?>" alt="<?= $e($card['title']) ?>"><?php else: ?><?= $e($card['title']) ?><?php endif; ?></h2>
    <?php if ($card['description'] !== ''): ?><p class="report-card-desc"><?= $e($card['description']) ?></p><?php endif; ?>
    <?php if ($card['prepared_for'] !== '' || $card['prepared_by'] !== ''): ?>
    <p class="report-card-by">Prepared<?php if ($card['prepared_for'] !== ''): ?> for <b><?= $e($card['prepared_for']) ?></b><?php endif; ?><?php if ($card['prepared_by'] !== ''): ?> by <b><?= $e($card['prepared_by']) ?></b><?php endif; ?></p>
    <?php endif; ?>
    <div class="report-card-spacer"></div>
  </div>
  <div class="report-card-fold report-card-foot"<?= $open ? ' inert' : '' ?>><div><div class="report-card-foot-row">
    <span><?= $e($card['note']) ?></span>
    <a class="report-card-btn" href="<?= $e($card['url']) ?>"<?= $card['locked'] ? ' data-unlock' : '' ?>><?= $e($card['action']) ?></a>
  </div></div></div>
  <?php if ($card['locked']): ?>
  <div class="report-card-fold report-card-panel" id="<?= $id ?>-panel"<?= $open ? '' : ' inert' ?>><div>
    <form method="post" action="<?= $e($card['url']) ?>">
      <label class="report-card-label" for="<?= $id ?>-password">Password</label>
      <div class="report-card-field">
        <input id="<?= $id ?>-password" type="password" name="password" autocomplete="current-password" required aria-describedby="<?= $id ?>-error"<?= $open ? ' autofocus' : '' ?>>
        <button type="button" class="report-card-eye" aria-label="Show password" aria-pressed="false"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
      </div>
      <p class="report-card-error" id="<?= $id ?>-error" role="alert"><?= $e($error) ?></p>
      <label class="report-card-remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
      <div class="report-card-actions">
        <?php if (!$open): ?><button type="button" class="report-card-cancel">Cancel</button><?php endif; ?>
        <button type="submit" class="report-card-btn">Continue</button>
      </div>
    </form>
  </div></div>
  <?php endif; ?>
</article>
