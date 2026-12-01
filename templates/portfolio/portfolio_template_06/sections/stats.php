<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'tji-stats tji-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="tji-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="tji-stat-grid" style="--tji-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="tji-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="tji-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-tji-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="tji-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
