<section <?= $view->attrs($section, 'sbr-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'sbr-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="sbr-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="sbr-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
