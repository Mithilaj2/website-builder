<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'mrf-stats mrf-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="mrf-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="mrf-stat-grid" style="--mrf-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="mrf-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="mrf-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-mrf-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="mrf-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
