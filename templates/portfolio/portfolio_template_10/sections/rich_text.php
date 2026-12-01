<section <?= $view->attrs($section, 'kmc-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'kmc-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="kmc-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="kmc-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
