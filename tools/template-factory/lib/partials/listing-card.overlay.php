<?php
/* One project tile for portfolios: the title and client sit over the image on a dark fade. No price. */
$it = $item ?? [];
$img = $view->img($it['image'] ?? '');
$facts = array_values(array_filter((array) ($it['facts'] ?? []), static fn ($f) => $f['card']));
$url = $view->listingUrl($it);
?>
<article class="{{p}}-listing {{p}}-listing-overlay<?= !empty($it['is_closed']) ? ' is-closed' : '' ?>">
  <div class="{{p}}-listing-img">
    <?php if ($img !== ''): ?><img src="<?= $img ?>" alt="" loading="lazy"><?php endif; ?>
    <?= $view->partial('listing-tags', ['item' => $it, 'for' => '']) ?>
    <div class="{{p}}-listing-body">
      <p class="{{p}}-listing-meta"><?php if (($it['category_name'] ?? '') !== ''): ?><span class="{{p}}-listing-type"><?= $view->e($it['category_name']) ?></span><?php endif; ?><?php foreach (array_slice($facts, 0, 2) as $f): ?><span><?= $view->e($f['value']) ?><span class="visually-hidden"> (<?= $view->e($f['label']) ?>)</span></span><?php endforeach; ?></p>
      <h3 class="{{p}}-listing-title"><a class="stretched-link" href="<?= $view->e($url) ?>"><?= $view->e($it['title'] ?? '') ?></a></h3>
      <?php if (($it['location'] ?? '') !== ''): ?><p class="{{p}}-listing-client"><?= $view->e($it['location']) ?></p><?php endif; ?>
    </div>
  </div>
</article>
