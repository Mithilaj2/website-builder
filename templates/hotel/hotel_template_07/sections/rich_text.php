<section <?= $view->attrs($section, 'dsc-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'dsc-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="dsc-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="dsc-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
