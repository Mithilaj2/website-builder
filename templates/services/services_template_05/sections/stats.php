<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'fxr-stats fxr-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="fxr-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="fxr-stat-grid" style="--fxr-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="fxr-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="fxr-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-fxr-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="fxr-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
