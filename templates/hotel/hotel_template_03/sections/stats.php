<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'pml-stats pml-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="pml-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="pml-stat-grid" style="--pml-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="pml-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="pml-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-pml-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="pml-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
