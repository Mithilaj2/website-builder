<section <?= $view->attrs($section, 'gtb-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'gtb-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="gtb-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="gtb-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
