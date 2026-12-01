<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'dsc-process dsc-process-cards') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="dsc-steps" style="--dsc-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="dsc-step">
          <span class="dsc-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="dsc-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="dsc-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="dsc-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
