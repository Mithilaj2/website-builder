<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'hpc-process hpc-process-cards') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="hpc-steps" style="--hpc-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="hpc-step">
          <span class="hpc-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="hpc-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="hpc-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="hpc-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
