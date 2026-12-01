<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'bbc-stats bbc-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="bbc-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="bbc-stat-grid" style="--bbc-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="bbc-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="bbc-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-bbc-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="bbc-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
