<section <?= $view->attrs($section, 'axg-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'axg-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="axg-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="axg-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
