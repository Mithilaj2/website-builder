<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'snh-process snh-process-cards') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="snh-steps" style="--snh-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="snh-step">
          <span class="snh-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="snh-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="snh-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="snh-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
