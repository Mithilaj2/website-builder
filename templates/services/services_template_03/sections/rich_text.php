<section <?= $view->attrs($section, 'snh-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'snh-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="snh-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="snh-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
