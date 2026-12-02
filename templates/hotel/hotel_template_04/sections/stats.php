<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'axg-stats axg-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="axg-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="axg-stat-grid" style="--axg-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="axg-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="axg-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-axg-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="axg-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
