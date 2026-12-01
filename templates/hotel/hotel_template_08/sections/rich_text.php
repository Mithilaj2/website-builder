<section <?= $view->attrs($section, 'gnh-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'gnh-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="gnh-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="gnh-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
