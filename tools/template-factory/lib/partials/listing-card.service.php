<?php
/* One service card: picture, name, who it suits, two facts, the starting price and a details button. */
$it = $item ?? [];
$cfg = $view->listingConfig();
$img = $view->img($it['image'] ?? '');
$facts = array_values(array_filter((array) ($it['facts'] ?? []), static fn ($f) => $f['card']));
$url = $view->listingUrl($it);
?>
<article class="{{p}}-listing {{p}}-listing-service {{p}}-card<?= !empty($it['is_closed']) ? ' is-closed' : '' ?>">
  <a class="{{p}}-listing-img" href="<?= $view->e($url) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($img !== ''): ?><img src="<?= $img ?>" alt="" loading="lazy"><?php endif; ?>
    <?= $view->partial('listing-tags', ['item' => $it, 'for' => '']) ?>
  </a>
  <div class="{{p}}-listing-body">
    <?php if (($it['category_name'] ?? '') !== ''): ?><span class="{{p}}-listing-type"><?= $view->e($it['category_name']) ?></span><?php endif; ?>
    <h3 class="{{p}}-listing-title"><a href="<?= $view->e($url) ?>"><?= $view->e($it['title'] ?? '') ?></a></h3>
    <?php if (($it['location'] ?? '') !== ''): ?><p class="{{p}}-listing-for"><i class="bi bi-person-check" aria-hidden="true"></i><span class="visually-hidden"><?= $view->e($cfg['location_label']) ?>: </span><?= $view->e($it['location']) ?></p><?php endif; ?>
    <?php if ($facts): ?>
      <ul class="{{p}}-listing-chips"><?php foreach (array_slice($facts, 0, 2) as $f): ?><li><?php if ($f['icon'] !== ''): ?><i class="bi <?= $view->e($f['icon']) ?>" aria-hidden="true"></i><?php endif; ?><span><?= $view->e($f['value']) ?></span><span class="visually-hidden"> <?= $view->e($f['label']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <div class="{{p}}-listing-foot">
      <span class="{{p}}-listing-amount"><?php if ($it['price_text'] !== ''): ?><small><?= $view->e($cfg['price_label']) ?></small> <strong><?= $view->e($it['price_text']) ?></strong><?php if (($it['price_note'] ?? '') !== ''): ?> <small><?= $view->e($it['price_note']) ?></small><?php endif; ?><?php else: ?><strong>Price on request</strong><?php endif; ?></span>
      <a class="{{p}}-listing-book" href="<?= $view->e($url) ?>"><?= empty($it['is_closed']) ? 'Details' : 'View' ?><span class="visually-hidden"> — <?= $view->e($it['title'] ?? '') ?></span> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
  </div>
</article>
