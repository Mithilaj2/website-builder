<section <?= $view->attrs($section, 'pml-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'pml-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="pml-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="pml-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
