<section <?= $view->attrs($section, 'cel-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'cel-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="cel-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="cel-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
