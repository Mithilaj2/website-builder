<?php $steps = (array) ($data['steps'] ?? []); ?>
<section <?= $view->attrs($section, 'pml-process pml-process-line') ?>>
  <div class="container">
    <?= $view->partial('section-head', ['data' => $data]) ?>
    <ol class="pml-steps" style="--pml-n:<?= max(1, min(5, count($steps))) ?>">
      <?php foreach ($steps as $i => $s): ?>
        <li class="pml-step">
          <span class="pml-step-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="pml-step-body">
            <?php if (($s['icon'] ?? '') !== ''): ?><span class="pml-step-icon"><?= $view->icon($s['icon']) ?></span><?php endif; ?>
            <h3 class="pml-feature-title"><?= $view->e($s['title'] ?? '') ?></h3>
            <?php if (($s['description'] ?? '') !== ''): ?><p><?= $view->text($s['description']) ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
