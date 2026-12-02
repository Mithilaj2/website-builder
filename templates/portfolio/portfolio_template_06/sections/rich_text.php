<section <?= $view->attrs($section, 'tji-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'tji-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="tji-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="tji-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
