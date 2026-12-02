<section <?= $view->attrs($section, 'bbc-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'bbc-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="bbc-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="bbc-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
