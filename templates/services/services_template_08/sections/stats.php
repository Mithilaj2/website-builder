<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'mgc-stats mgc-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="mgc-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="mgc-stat-grid" style="--mgc-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="mgc-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="mgc-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-mgc-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="mgc-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
