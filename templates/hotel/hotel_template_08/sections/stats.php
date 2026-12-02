<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'gnh-stats gnh-stats-cards') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="gnh-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="gnh-stat-grid" style="--gnh-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="gnh-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="gnh-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-gnh-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="gnh-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
