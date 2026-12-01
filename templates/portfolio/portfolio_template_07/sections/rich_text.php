<section <?= $view->attrs($section, 'mrf-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'mrf-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="mrf-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="mrf-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
