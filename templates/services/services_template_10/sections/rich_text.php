<section <?= $view->attrs($section, 'hpc-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'hpc-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="hpc-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="hpc-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
