<?php /** @var array $company */ ?>
<main class="container py-5 text-center share-closed">
  <img src="<?= e($company['logo']) ?>" alt="<?= e($company['name']) ?>" class="share-logo mb-4">
  <h1 class="h4"><?= !empty($missing) ? 'This link does not exist' : 'This link has expired' ?></h1>
  <p class="text-muted">Please ask us for a new link to see our website designs.</p>
</main>
