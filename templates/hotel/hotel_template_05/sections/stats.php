<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'csm-stats csm-stats-inline') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="csm-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="csm-stat-grid" style="--csm-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="csm-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="csm-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-csm-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="csm-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
