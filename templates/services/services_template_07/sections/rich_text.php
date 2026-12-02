<section <?= $view->attrs($section, 'tcc-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'tcc-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="tcc-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="tcc-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
