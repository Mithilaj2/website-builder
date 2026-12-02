<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'byf-stats byf-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="byf-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="byf-stat-grid" style="--byf-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="byf-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="byf-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-byf-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="byf-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
