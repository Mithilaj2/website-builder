<?php $items = (array) ($data['items'] ?? []); ?>
<section <?= $view->attrs($section, 'kfr-stats kfr-stats-band') ?>>
  <div class="container">
    <?php if (($data['heading'] ?? '') !== ''): ?><h2 class="kfr-stats-heading"><?= $view->e($data['heading']) ?></h2><?php endif; ?>
    <div class="kfr-stat-grid" style="--kfr-n:<?= max(1, min(4, count($items))) ?>">
      <?php foreach ($items as $item): ?>
        <div class="kfr-stat"><?php if (($item['icon'] ?? '') !== ''): ?><span class="kfr-stat-icon"><?= $view->icon($item['icon']) ?></span><?php endif; ?><strong><span data-kfr-count="<?= $view->e(preg_replace('/[^0-9.]/', '', (string) ($item['number'] ?? ''))) ?>"><?= $view->e($item['number'] ?? '') ?></span><?= $view->e($item['suffix'] ?? '') ?></strong><span class="kfr-stat-label"><?= $view->e($item['label'] ?? '') ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
