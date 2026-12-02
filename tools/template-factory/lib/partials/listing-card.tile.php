<?php
/* One service as a compact tile: a short picture, the starting price on a band, then the name, who it suits and two facts. */
$it = $item ?? [];
$cfg = $view->listingConfig();
$img = $view->img($it['image'] ?? '');
$facts = array_values(array_filter((array) ($it['facts'] ?? []), static fn ($f) => $f['card']));
$url = $view->listingUrl($it);
?>
<article class="{{p}}-listing {{p}}-listing-tile {{p}}-card<?= !empty($it['is_closed']) ? ' is-closed' : '' ?>">
  <a class="{{p}}-listing-img" href="<?= $view->e($url) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($img !== ''): ?><img src="<?= $img ?>" alt="" loading="lazy"><?php endif; ?>
    <?= $view->partial('listing-tags', ['item' => $it, 'for' => '']) ?>
  </a>
  <p class="{{p}}-listing-band"><?php if ($it['price_text'] !== ''): ?><span><?= $view->e($cfg['price_label']) ?></span> <strong><?= $view->e($it['price_text']) ?></strong><?php if (($it['price_note'] ?? '') !== ''): ?> <span><?= $view->e($it['price_note']) ?></span><?php endif; ?><?php else: ?><strong>Price on request</strong><?php endif; ?></p>
  <div class="{{p}}-listing-body">
    <h3 class="{{p}}-listing-title"><a class="stretched-link" href="<?= $view->e($url) ?>"><?= $view->e($it['title'] ?? '') ?></a></h3>
    <?php if (($it['location'] ?? '') !== ''): ?><p class="{{p}}-listing-for"><i class="bi bi-person-check" aria-hidden="true"></i><span class="visually-hidden"><?= $view->e($cfg['location_label']) ?>: </span><?= $view->e($it['location']) ?></p><?php endif; ?>
    <?php if ($facts): ?>
      <ul class="{{p}}-listing-facts"><?php foreach (array_slice($facts, 0, 2) as $f): ?><li><?php if ($f['icon'] !== ''): ?><i class="bi <?= $view->e($f['icon']) ?>" aria-hidden="true"></i><?php endif; ?><span><?= $view->e($f['value']) ?></span><span class="visually-hidden"> <?= $view->e($f['label']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
</article>
