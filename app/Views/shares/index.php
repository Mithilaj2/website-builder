<?php
/** @var array $links @var array $picks @var array $categories @var array $clients */
$canManage = can('clients.manage');
$badge = ['open' => ['success', 'Open'], 'expired' => ['secondary', 'Expired'], 'off' => ['danger', 'Switched off']];
?>
<div class="card mb-4">
  <div class="card-header d-flex flex-wrap align-items-center gap-2">
    <div>
      <h2 class="h6 mb-0">Links to share designs with clients</h2>
      <small class="text-muted">A client opens the link without logging in, sees the templates you chose (all or one category), opens live demos and tells you which ones they like.</small>
    </div>
    <?php if ($canManage): ?>
      <button class="btn btn-primary btn-sm ms-auto" id="btnNewShare" data-bs-toggle="modal" data-bs-target="#shareModal"><i class="bi bi-share me-1"></i>Share with client</button>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" id="shareTable">
      <thead class="table-light"><tr><th>Link</th><th>Designs</th><th>Client</th><th>Works until</th><th class="text-end">Opened</th><th class="text-end">Choices</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (!$links): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No links yet. Click <strong>Share with client</strong> to make one.</td></tr>
      <?php endif; ?>
      <?php foreach ($links as $l): [$cls, $txt] = $badge[$l['state']]; ?>
        <tr>
          <td><div class="fw-semibold"><?= e($l['title']) ?></div><small class="text-muted">by <?= e((string) $l['created_by_name']) ?>, <?= e(date('j M Y', strtotime((string) $l['created_at']))) ?></small></td>
          <td><?= $l['category_name'] ? e($l['category_name']) : 'All categories' ?></td>
          <td><?= $l['client_name'] ? e($l['client_name']) : '<span class="text-muted">—</span>' ?></td>
          <td><?= $l['expires_at'] ? e(date('j M Y', strtotime((string) $l['expires_at']))) : 'No end date' ?></td>
          <td class="text-end"><?= (int) $l['views'] ?><?php if ($l['last_viewed_at']): ?><br><small class="text-muted">last <?= e(date('j M, H:i', strtotime((string) $l['last_viewed_at']))) ?></small><?php endif; ?></td>
          <td class="text-end"><?= (int) $l['picks'] ?></td>
          <td><span class="badge text-bg-<?= $cls ?>"><?= $txt ?></span></td>
          <td class="text-end text-nowrap">
            <?php if ($l['state'] === 'open'): ?>
              <button class="btn btn-sm btn-outline-secondary" data-copy="<?= e($l['url']) ?>" title="Copy link"><i class="bi bi-clipboard"></i><span class="visually-hidden">Copy link</span></button>
              <a class="btn btn-sm btn-outline-success" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($l['title'] . ': ' . $l['url']) ?>" title="Send on WhatsApp"><i class="bi bi-whatsapp"></i><span class="visually-hidden">Send on WhatsApp</span></a>
              <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="<?= e($l['url']) ?>" title="Open as the client sees it"><i class="bi bi-box-arrow-up-right"></i><span class="visually-hidden">Open</span></a>
              <?php if ($canManage): ?>
                <button class="btn btn-sm btn-outline-danger" data-post="<?= e(url('template-shares/' . $l['id'] . '/revoke')) ?>" data-confirm="Switch off “<?= e($l['title']) ?>”? The client will no longer be able to open it." data-confirm-text="Switch off" data-reload-page="1" title="Switch off"><i class="bi bi-slash-circle"></i><span class="visually-hidden">Switch off</span></button>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header"><h2 class="h6 mb-0">Designs clients chose</h2></div>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>When</th><th>Design</th><th>Client</th><th>Contact</th><th>Note</th><th>Link</th></tr></thead>
      <tbody>
      <?php if (!$picks): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No choices yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($picks as $p): ?>
        <tr>
          <td class="text-nowrap"><?= e(date('j M Y, H:i', strtotime((string) $p['created_at']))) ?></td>
          <td><?php if ($p['template_id']): ?><a href="<?= e(url('templates/' . $p['template_id'])) ?>"><?= e((string) $p['template_name']) ?></a><br><small class="text-muted font-monospace"><?= e((string) $p['template_code']) ?></small><?php else: ?><span class="text-muted">Template removed</span><?php endif; ?></td>
          <td><?= e($p['name']) ?><?php if ($p['client_name']): ?><br><small class="text-muted"><?= e($p['client_name']) ?></small><?php endif; ?></td>
          <td class="text-nowrap"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $p['phone'])) ?>"><?= e($p['phone']) ?></a><?php if ($p['email']): ?><br><a href="mailto:<?= e($p['email']) ?>" class="small"><?= e($p['email']) ?></a><?php endif; ?></td>
          <td class="small" style="max-width:320px"><?= nl2br(e($p['note'])) ?></td>
          <td class="small"><?= e($p['share_title']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
    <form data-ajax action="<?= e(url('template-shares')) ?>" id="shareForm" novalidate>
      <?= csrf_field() ?>
      <div class="modal-header"><h5 class="modal-title" id="shareModalTitle">Share designs with a client</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <div class="alert alert-danger form-alert d-none py-2 small"></div>
        <div class="mb-3">
          <label class="form-label" for="shareCategory">Designs to show</label>
          <select class="form-select" id="shareCategory" name="category_id">
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?> (<?= (int) $c['n'] ?>)</option><?php endforeach; ?>
            <option value="">All categories</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="shareClient">Client (optional)</label>
          <select class="form-select" id="shareClient" name="client_id">
            <option value="">— Not linked to a client —</option>
            <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['business_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label" for="shareTitle">Title the client sees</label>
          <input class="form-control" id="shareTitle" name="title" maxlength="150" required>
          <div class="form-text">For example “Website designs for Sunrise Tours”.</div>
        </div>
        <div class="row g-3 mb-1">
          <div class="col-sm-6">
            <label class="form-label" for="shareExpiry">Link works for</label>
            <select class="form-select" id="shareExpiry" name="expires_days">
              <option value="7">7 days</option><option value="30" selected>30 days</option><option value="90">90 days</option><option value="0">No end date</option>
            </select>
          </div>
          <div class="col-sm-6 d-flex align-items-end">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="sharePicks" name="allow_picks" value="1" checked>
              <label class="form-check-label" for="sharePicks">Client can choose designs</label>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit" data-busy-text="Creating…">Create link</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="shareDoneModal" tabindex="-1" aria-labelledby="shareDoneTitle" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="shareDoneTitle">Link ready</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <p class="mb-2"><span data-share-count></span> designs. Send this link to the client:</p>
      <div class="input-group mb-3">
        <input class="form-control font-monospace small" id="shareUrl" readonly aria-label="Link">
        <button class="btn btn-outline-secondary" type="button" data-copy-from="#shareUrl"><i class="bi bi-clipboard me-1"></i>Copy</button>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-success" id="shareWhatsApp" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>Send on WhatsApp</a>
        <a class="btn btn-outline-secondary" id="shareEmail"><i class="bi bi-envelope me-1"></i>Email</a>
        <a class="btn btn-outline-primary" id="shareOpen" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Open as the client sees it</a>
      </div>
    </div>
    <div class="modal-footer"><button class="btn btn-primary" data-bs-dismiss="modal">Done</button></div>
  </div></div>
</div>
<?php endif; ?>
