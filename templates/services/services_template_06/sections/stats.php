<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'csi-stats csi-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="csi-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="csi-stat-grid" style="--csi-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="csi-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="csi-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-csi-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="csi-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
