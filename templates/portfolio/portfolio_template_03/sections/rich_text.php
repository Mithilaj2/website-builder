<section <?= $view->attrs($section, 'ltr-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'ltr-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="ltr-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="ltr-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
