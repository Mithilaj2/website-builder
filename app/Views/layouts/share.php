<?php /** @var string $content */ /** Layout for pages a client opens through a template share link (no builder navigation). */ ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="referrer" content="no-referrer">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="base-url" content="<?= e(rtrim(url(''), '/')) ?>">
  <title><?= e($title ?? 'Website designs') ?> · <?= e($company['name'] ?? 'Channel Softech') ?></title>
  <link rel="icon" href="<?= e(asset('assets/images/logo-sm.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/share.css')) ?>">
</head>
<body class="share-body">
  <?= $content ?>
  <div class="toast-container position-fixed top-0 end-0 p-3" id="toastArea"></div>
  <script src="<?= e(asset('assets/vendor/jquery/jquery.min.js')) ?>"></script>
  <script src="<?= e(asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
  <script src="<?= e(asset('assets/js/app.js')) ?>"></script>
  <script src="<?= e(asset('assets/js/pages/share-gallery.js')) ?>"></script>
</body>
</html>
