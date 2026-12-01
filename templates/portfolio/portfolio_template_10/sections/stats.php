<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'kmc-stats kmc-stats-inline') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="kmc-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="kmc-stat-grid" style="--kmc-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="kmc-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="kmc-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-kmc-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="kmc-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
