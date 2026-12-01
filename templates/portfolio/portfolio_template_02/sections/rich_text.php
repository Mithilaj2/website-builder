<section <?= $view->attrs($section, 'kfr-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'kfr-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="kfr-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="kfr-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
