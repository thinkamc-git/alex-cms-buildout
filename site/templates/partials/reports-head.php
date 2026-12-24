<?php
declare(strict_types=1);
if (!defined('TEMPLATE_OK')) { http_response_code(404); exit; }
/** Shared <head> for the /reports/ screens. Expects $e and $pageTitle. */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@500;600;700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<?php foreach (['tokens', 'base', 'typography', 'views', 'public/pages', 'public/blocks', 'public/reports'] as $css): $href = "/_ds/css/$css.css"; ?>
  <link rel="stylesheet" href="<?= $href . asset_ver($href) ?>">
<?php endforeach; ?>
  <link rel="icon" type="image/png" href="/_layout/favicon<?= APP_ENV === 'staging' ? '-stage' : '' ?>.png">
</head>
