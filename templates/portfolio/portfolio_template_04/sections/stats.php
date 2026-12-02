<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'mmi-stats mmi-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="mmi-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="mmi-stat-grid" style="--mmi-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="mmi-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="mmi-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-mmi-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="mmi-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
