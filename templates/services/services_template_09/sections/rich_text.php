<section <?= $view->attrs($section, 'ssm-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'ssm-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="ssm-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="ssm-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
