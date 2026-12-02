<section <?= $view->attrs($section, 'mgc-richtext') ?>>
  <div class="container">
    <div class="<?= ($data['width'] ?? 'narrow') === 'wide' ? '' : 'mgc-narrow' ?>">
      <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="mgc-title mb-4"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
      <div class="mgc-rich"><?= $view->rich($data['content'] ?? '') ?></div>
    </div>
  </div>
</section>
