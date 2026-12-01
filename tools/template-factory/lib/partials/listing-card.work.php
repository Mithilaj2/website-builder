<?php
/* One project tile for portfolios: a large image with the title, client and facts set underneath. No price. */
$it = $item ?? [];
$img = $view->img($it['image'] ?? '');
$facts = array_values(array_filter((array) ($it['facts'] ?? []), static fn ($f) => $f['card']));
$url = $view->listingUrl($it);
?>
<article class="{{p}}-listing {{p}}-listing-work<?= !empty($it['is_closed']) ? ' is-closed' : '' ?>">
  <a class="{{p}}-listing-img" href="<?= $view->e($url) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($img !== ''): ?><img src="<?= $img ?>" alt="" loading="lazy"><?php endif; ?>
    <?= $view->partial('listing-tags', ['item' => $it, 'for' => '']) ?>
    <span class="{{p}}-listing-go"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
  </a>
  <div class="{{p}}-listing-body">
    <p class="{{p}}-listing-meta"><?php if (($it['category_name'] ?? '') !== ''): ?><span class="{{p}}-listing-type"><?= $view->e($it['category_name']) ?></span><?php endif; ?><?php foreach (array_slice($facts, 0, 2) as $f): ?><span><?= $view->e($f['value']) ?><span class="visually-hidden"> (<?= $view->e($f['label']) ?>)</span></span><?php endforeach; ?></p>
    <h3 class="{{p}}-listing-title"><a href="<?= $view->e($url) ?>"><?= $view->e($it['title'] ?? '') ?></a></h3>
    <?php if (($it['location'] ?? '') !== ''): ?><p class="{{p}}-listing-client"><?= $view->e($it['location']) ?></p><?php endif; ?>
  </div>
</article>
