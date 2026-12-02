<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'snh-stats snh-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="snh-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="snh-stat-grid" style="--snh-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="snh-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="snh-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-snh-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="snh-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
