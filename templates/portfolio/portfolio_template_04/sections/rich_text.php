<section <?= $view->attrs($section, 'mmi-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'mmi-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="mmi-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="mmi-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
