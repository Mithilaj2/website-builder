<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'vls-stats vls-stats-inline') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="vls-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="vls-stat-grid" style="--vls-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="vls-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="vls-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-vls-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="vls-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
