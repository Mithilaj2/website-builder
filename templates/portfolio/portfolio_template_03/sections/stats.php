<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'ltr-stats ltr-stats-inline') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="ltr-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="ltr-stat-grid" style="--ltr-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="ltr-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="ltr-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-ltr-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="ltr-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
