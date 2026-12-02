$(function () {
  /* ---------- Disk space: sizes of backups, exports and temporary files, with clean-ups ---------- */
  const $card = $('#storageCard');
  if (!$card.length) return;
  const $out = $card.find('.storage-table');

  function load() {
    $out.html('<div class="text-center p-3"><div class="spinner-border spinner-border-sm text-primary"></div> Measuring…</div>');
    $.getJSON($card.data('url')).done(function (res) {
      let html = '<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>What</th><th class="text-end">Size</th><th></th></tr></thead><tbody>';
      $.each(res.groups, function (key, g) {
        let action = '<span class="small text-muted">Kept</span>';
        if (g.clean) {
          action = g.clean.count > 0
            ? '<button class="btn btn-sm btn-outline-danger" data-clean="' + WB.esc(g.clean.key) + '" data-text="' + WB.esc(g.clean.text) + '">Free ' + WB.esc(g.clean.size) + '</button>'
            : '<span class="small text-muted text-nowrap">Nothing to clean</span>';
        }
        html += '<tr><td>' + WB.esc(g.label) + (g.count !== null ? ' <span class="text-muted small">(' + Number(g.count) + ')</span>' : '') +
          (g.clean && g.clean.count > 0 ? '<div class="small text-muted">' + WB.esc(g.clean.text) + ': ' + Number(g.clean.count) + '</div>' : '') +
          '</td><td class="text-end text-nowrap">' + WB.esc(g.size) + '</td><td class="text-end">' + action + '</td></tr>';
      });
      html += '</tbody><tfoot><tr><th>Total</th><th class="text-end text-nowrap">' + WB.esc(res.total) + '</th><th></th></tr></tfoot></table></div>';
      $out.html(html);
    }).fail(function () {
      $out.html('<div class="alert alert-danger py-2 small mb-0">Could not measure disk space.</div>');
    });
  }

  $out.on('click', '[data-clean]', function () {
    const $b = $(this);
    WB.confirm({ title: 'Free disk space?', message: $b.data('text') + '. This cannot be undone.', confirmText: 'Remove' }).then(function (ok) {
      if (!ok) return;
      WB.busy($b, true);
      WB.post($card.data('clean'), { key: $b.data('clean') })
        .done(r => { WB.toast(r.message); load(); })
        .fail(x => { WB.toast((x.responseJSON || {}).message || 'Clean-up failed.', 'danger'); WB.busy($b, false); });
    });
  });

  $('#btnStorageRefresh').on('click', load);
  load();
});
