/* Client template gallery: category filter and "I like this one" */
$(function () {
  $('.share-filters').on('click', '[data-cat]', function () {
    const cat = $(this).data('cat');
    $('.share-filters [data-cat]').removeClass('btn-dark').addClass('btn-outline-dark').attr('aria-pressed', 'false');
    $(this).removeClass('btn-outline-dark').addClass('btn-dark').attr('aria-pressed', 'true');
    $('.share-item').each(function () { $(this).toggleClass('d-none', !!cat && $(this).data('cat') !== cat); });
  });

  const $m = $('#pickModal');
  if (!$m.length) return;
  const modal = new bootstrap.Modal($m[0]);
  function openPick(id, name) {
    const $f = $('#pickForm');
    $f.removeClass('d-none').find('[name=template_id]').val(id);
    $f.find('[name=note]').val('');
    $f.find('.wb-fail').remove();
    $('#pickDone').addClass('d-none').text('');
    $m.find('[data-pick-name]').text('“' + name + '”');
    // Remember the client's details between choices
    try { const s = JSON.parse(localStorage.getItem('wbPickContact') || '{}'); ['name', 'phone', 'email'].forEach(k => { if (s[k] && !$f.find('[name=' + k + ']').val()) $f.find('[name=' + k + ']').val(s[k]); }); } catch (e) { /* storage unavailable */ }
    modal.show();
  }
  $(document).on('click', '[data-pick]', function () { openPick($(this).data('pick'), $(this).data('name')); });
  $('#pickForm').on('submit', function () {
    const $f = $(this);
    try { localStorage.setItem('wbPickContact', JSON.stringify({ name: $f.find('[name=name]').val(), phone: $f.find('[name=phone]').val(), email: $f.find('[name=email]').val() })); } catch (e) { /* storage unavailable */ }
  });
  $('#pickForm').on('wb:saved', function () {
    const id = $(this).find('[name=template_id]').val();
    $('[data-pick="' + id + '"]').removeClass('btn-outline-success').addClass('btn-success')
      .html('<i class="bi bi-check-lg me-1"></i>Sent');
  });
  // Coming back from a live demo's "I like this one"
  const want = new URLSearchParams(location.search).get('pick');
  if (want) {
    const $b = $('[data-pick="' + want + '"]').first();
    if ($b.length) { $b[0].scrollIntoView({ block: 'center' }); openPick(want, $b.data('name')); }
    history.replaceState(null, '', location.pathname);
  }
});
