<section <?= $view->attrs($section, 'csm-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'csm-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="csm-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="csm-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
