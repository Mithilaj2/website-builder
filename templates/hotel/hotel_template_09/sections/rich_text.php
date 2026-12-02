<section <?= $view->attrs($section, 'kyl-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'kyl-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="kyl-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="kyl-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
