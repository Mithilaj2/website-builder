<section <?= $view->attrs($section, 'csi-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'csi-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="csi-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="csi-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
