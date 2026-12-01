<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'csm-process csm-process-line') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="csm-steps" style="--csm-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="csm-step">
          <span class="csm-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="csm-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="csm-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="csm-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
