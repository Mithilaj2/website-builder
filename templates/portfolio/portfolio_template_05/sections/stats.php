<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'nrd-stats nrd-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="nrd-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="nrd-stat-grid" style="--nrd-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="nrd-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="nrd-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-nrd-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="nrd-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
