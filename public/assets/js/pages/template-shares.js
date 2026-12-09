/* Shared designs: create a link for a client, copy / WhatsApp it */
$(function () {
  function copy(text) {
    const ok = () => WB.toast('Link copied.');
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text).then(ok, () => WB.toast('Copy failed. Select the link and copy it.', 'warning'));
    const $t = $('<textarea class="visually-hidden">').val(text).appendTo('body'); $t[0].select(); document.execCommand('copy'); $t.remove(); ok();
  }
  $(document).on('click', '[data-copy]', function () { copy($(this).data('copy')); });
  $(document).on('click', '[data-copy-from]', function () { copy($($(this).data('copy-from')).val()); });

  const $f = $('#shareForm');
  if (!$f.length) return;
  // Suggest a title from the client and category, until someone types their own
  let typed = false;
  $f.find('[name=title]').on('input', () => { typed = true; });
  function suggest() {
    if (typed) return;
    const client = $f.find('[name=client_id] option:selected').val() ? $f.find('[name=client_id] option:selected').text() : '';
    const cat = $f.find('[name=category_id] option:selected').val() ? $f.find('[name=category_id] option:selected').text().replace(/\s*\(\d+\)$/, '') : '';
    $f.find('[name=title]').val((cat ? cat + ' website designs' : 'Website designs') + (client ? ' for ' + client : ''));
  }
  $f.on('change', '[name=client_id], [name=category_id]', suggest);
  $('#shareModal').on('show.bs.modal', function () { typed = false; $f.find('.wb-fail').remove(); suggest(); });

  // Preselect from the URL, e.g. template-shares?new=1&category=3 (from the Templates page)
  const q = new URLSearchParams(location.search);
  if (q.get('category')) $f.find('[name=category_id]').val(q.get('category'));
  if (q.get('client')) $f.find('[name=client_id]').val(q.get('client'));
  if (q.get('new')) { bootstrap.Modal.getOrCreateInstance(document.getElementById('shareModal')).show(); history.replaceState(null, '', location.pathname); }

  $f.on('wb:saved', function (e, res) {
    const msg = res.title + ': ' + res.url;
    $('#shareUrl').val(res.url);
    $('[data-share-count]').text(res.templates);
    $('#shareWhatsApp').attr('href', 'https://wa.me/?text=' + encodeURIComponent(msg));
    $('#shareEmail').attr('href', 'mailto:?subject=' + encodeURIComponent(res.title) + '&body=' + encodeURIComponent('Here are our website designs. Open a live demo of each and tell us which ones you like:\n\n' + res.url));
    $('#shareOpen').attr('href', res.url);
    const done = bootstrap.Modal.getOrCreateInstance(document.getElementById('shareDoneModal'));
    setTimeout(() => done.show(), 350);
    $('#shareDoneModal').one('hidden.bs.modal', () => window.location.reload());
  });
});
