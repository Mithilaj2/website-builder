<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'csi-process csi-process-line') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="csi-steps" style="--csi-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="csi-step">
          <span class="csi-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="csi-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="csi-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="csi-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
