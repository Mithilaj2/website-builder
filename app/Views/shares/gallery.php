<?php
/** @var array $share @var array $templates @var array $company */
$cats = array_values(array_unique(array_column($templates, 'category_name')));
$showCats = !$share['category_id'] && count($cats) > 1;
?>
<header class="share-header">
  <div class="container d-flex align-items-center gap-3 py-3">
    <img src="<?= e($company['logo']) ?>" alt="<?= e($company['name']) ?>" class="share-logo">
  </div>
</header>

<main class="container py-4 py-md-5">
  <div class="share-intro mb-4">
    <h1 class="h3 mb-2"><?= e($share['title']) ?></h1>
    <p class="text-muted mb-0">
      <?= count($templates) ?> website design<?= count($templates) === 1 ? '' : 's' ?><?= $share['category_name'] ? ' for ' . e($share['category_name']) : '' ?>.
      Open a <strong>live demo</strong> to click through the full website<?= (int) $share['allow_picks'] ? ', then tell us which ones you like' : '' ?>.
      Every design is set up with your own name, logo, photos and content.
    </p>
    <?php if ($share['expires_at']): ?>
      <p class="small text-muted mt-2 mb-0"><i class="bi bi-clock me-1"></i>This link works until <?= e(date('j M Y', strtotime((string) $share['expires_at']))) ?>.</p>
    <?php endif; ?>
  </div>

  <?php if ($showCats): ?>
    <div class="share-filters d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter by category">
      <button type="button" class="btn btn-sm btn-dark" data-cat="">All</button>
      <?php foreach ($cats as $c): ?>
        <button type="button" class="btn btn-sm btn-outline-dark" data-cat="<?= e($c) ?>"><?= e($c) ?></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!$templates): ?>
    <div class="alert alert-light border">No designs are available on this link right now. Please contact us.</div>
  <?php endif; ?>

  <div class="row g-4">
    <?php foreach ($templates as $t): ?>
      <div class="col-sm-6 col-lg-4 share-item" data-cat="<?= e($t['category_name']) ?>">
        <article class="card share-card h-100">
          <a href="<?= e($t['demo_url']) ?>" target="_blank" rel="noopener" class="share-shot" aria-label="Open the live demo of <?= e($t['name']) ?>">
            <?php if ($t['image_url']): ?>
              <img src="<?= e($t['image_url']) ?>" alt="<?= e($t['name']) ?> home page" loading="lazy">
            <?php else: ?>
              <span class="share-noshot"><i class="bi bi-image"></i></span>
            <?php endif; ?>
          </a>
          <div class="card-body d-flex flex-column">
            <?php if ($showCats): ?><span class="badge text-bg-light align-self-start mb-2"><?= e($t['category_name']) ?></span><?php endif; ?>
            <h2 class="h6 mb-1"><?= e($t['name']) ?></h2>
            <p class="small text-muted mb-3 share-desc"><?= e((string) $t['description']) ?></p>
            <div class="mt-auto d-flex flex-wrap gap-2">
              <a class="btn btn-sm btn-primary" href="<?= e($t['demo_url']) ?>" target="_blank" rel="noopener"><i class="bi bi-eye me-1"></i>Live demo</a>
              <?php if ((int) $share['allow_picks']): ?>
                <button type="button" class="btn btn-sm btn-outline-success" data-pick="<?= (int) $t['id'] ?>" data-name="<?= e($t['name']) ?>"><i class="bi bi-heart me-1"></i>I like this one</button>
              <?php endif; ?>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
</main>

<footer class="share-footer">
  <div class="container py-4 small text-muted">© <?= date('Y') ?> <?= e($company['name']) ?></div>
</footer>

<?php if ((int) $share['allow_picks']): ?>
<div class="modal fade" id="pickModal" tabindex="-1" aria-labelledby="pickTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="pickTitle">I like <span data-pick-name></span></h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body">
      <div class="alert alert-success d-none" id="pickDone" role="status"></div>
      <form data-ajax data-success="#pickDone" action="<?= e(url('t/' . $share['token'] . '/pick')) ?>" id="pickForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="template_id" value="">
        <div class="alert alert-danger form-alert d-none py-2 small" role="alert"></div>
        <p class="small text-muted">Send us your choice and we'll call you to talk it through. You can choose more than one.</p>
        <div class="mb-3"><label class="form-label" for="pickName">Your name *</label><input class="form-control" id="pickName" name="name" autocomplete="name" required maxlength="120"></div>
        <div class="mb-3"><label class="form-label" for="pickPhone">Mobile number *</label><input class="form-control" id="pickPhone" name="phone" type="tel" autocomplete="tel" required maxlength="20"></div>
        <div class="mb-3"><label class="form-label" for="pickEmail">Email</label><input class="form-control" id="pickEmail" name="email" type="email" autocomplete="email" maxlength="190"></div>
        <div class="mb-3"><label class="form-label" for="pickNote">Anything to change? (colours, pages, ideas)</label><textarea class="form-control" id="pickNote" name="note" rows="3" maxlength="1000"></textarea></div>
        <button class="btn btn-success w-100" type="submit" data-busy-text="Sending…">Send my choice</button>
      </form>
    </div>
  </div></div>
</div>
<?php endif; ?>
