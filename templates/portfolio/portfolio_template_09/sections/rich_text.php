<section <?= $view->attrs($section, 'byf-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'byf-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="byf-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="byf-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
