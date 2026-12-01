<section <?= $view->attrs($section, 'nrd-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'nrd-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="nrd-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="nrd-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
