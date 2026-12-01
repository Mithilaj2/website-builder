<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'axg-process axg-process-cards') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="axg-steps" style="--axg-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="axg-step">
          <span class="axg-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="axg-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="axg-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="axg-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
