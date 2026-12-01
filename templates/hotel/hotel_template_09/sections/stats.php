<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'kyl-stats kyl-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="kyl-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="kyl-stat-grid" style="--kyl-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="kyl-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="kyl-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-kyl-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="kyl-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
