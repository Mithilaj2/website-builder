<?php /** @var array $share @var array $template @var string $galleryUrl */
/* A bar on top of a live demo opened through a share link. Self-contained styles: it sits inside the template's page. */ ?>
<div id="wb-demo-bar" role="region" aria-label="Design demo" style="position:fixed;left:50%;bottom:16px;transform:translateX(-50%);z-index:2147483000;display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:center;max-width:calc(100% - 24px);padding:8px 10px;border-radius:999px;background:rgba(17,24,39,.92);color:#fff;font:500 14px/1.3 system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.3)">
  <a href="<?= e($galleryUrl) ?>" style="color:#fff;text-decoration:none;padding:6px 10px">&larr; All designs</a>
  <span style="opacity:.75;padding:0 4px">Demo: <?= e($template['name']) ?></span>
  <?php if ((int) $share['allow_picks']): ?>
    <a href="<?= e($galleryUrl . '?pick=' . (int) $template['id']) ?>" style="background:#16a34a;color:#fff;text-decoration:none;padding:7px 14px;border-radius:999px;font-weight:600">&#9829; I like this one</a>
  <?php endif; ?>
</div>
