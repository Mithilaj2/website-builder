<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'hpc-stats hpc-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="hpc-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="hpc-stat-grid" style="--hpc-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="hpc-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="hpc-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-hpc-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="hpc-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
