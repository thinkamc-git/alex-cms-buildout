<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/** Password screen. $ctx: client (reports_client()), error, action. */
$client    = $ctx['client'];
$error     = $ctx['error'];
$pageTitle = $client['name'] . ' reports';
require __DIR__ . '/partials/reports-head.php';
?>
<body class="reports-login">
<main class="reports-login-card">
  <div class="index-eyebrow"><?= $e($client['name']) ?></div>
  <h1 class="index-title"><?= $e($client['heading']) ?></h1>
  <p class="index-subtitle"><?= $e($client['message']) ?></p>
  <form class="form" method="post" action="<?= $e($ctx['action']) ?>">
    <div class="form-field">
      <label class="form-label" for="password">Password</label>
      <input class="form-input" id="password" name="password" type="password" autocomplete="current-password" required autofocus<?= $error !== '' ? ' aria-invalid="true" aria-describedby="password-error"' : '' ?>>
      <?php if ($error !== ''): ?>
        <p class="form-error" id="password-error" role="alert"><?= $e($error) ?></p>
      <?php endif; ?>
    </div>
    <button class="btn-dark" type="submit"><?= $e($client['button']) ?></button>
  </form>
</main>
</body>
</html>
