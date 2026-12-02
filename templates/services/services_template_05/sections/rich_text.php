<section <?= $view->attrs($section, 'fxr-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'fxr-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="fxr-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="fxr-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
