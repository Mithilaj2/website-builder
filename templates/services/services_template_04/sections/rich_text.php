<section <?= $view->attrs($section, 'vls-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'vls-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="vls-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="vls-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
