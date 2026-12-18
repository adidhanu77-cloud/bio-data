/* BioCraft – bio-data form (stepper, dynamic rows, photo preview, CGPA calc), customiser live preview, misc page actions */
$(function () {
  /* ---------- photo live preview (create form + profile) ---------- */
  $('#photoInput').on('change', function () {
    var f = this.files[0], $f = $(this).closest('.field');
    if (!f) return;
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) < 0) { BC.setError($(this), 'Only JPG, PNG or WEBP images are allowed.'); this.value = ''; return; }
    if (f.size > 2 * 1024 * 1024) { BC.setError($(this), 'Photo must be smaller than 2 MB.'); this.value = ''; return; }
    BC.setError($(this), '');
    var rd = new FileReader();
    rd.onload = function (e) { $('#photoPreview').attr('src', e.target.result).show(); $('#photoIcon,#avatarLetter').hide(); $('#photoBtnText').text('Change photograph'); };
    rd.readAsDataURL(f);
  });

  /* ---------- delete modal (my_biodata) ---------- */
  $('.js-delete').on('click', function () {
    $('#delId').val($(this).data('id')); $('#delTitle').text($(this).data('title'));
    new bootstrap.Modal('#deleteModal').show();
  });
  $('#printBtn').on('click', function () { window.print(); });

  /* ---------- multi-step bio-data form ---------- */
  var $form = $('#bioForm');
  if ($form.length) {
    var $steps = $('.step'), total = $steps.length, cur = 0, firstErrStep = null;
    function show(i) {
      cur = Math.max(0, Math.min(total - 1, i));
      $steps.removeClass('active').eq(cur).addClass('active');
      $('.step-pill').each(function (k) { $(this).toggleClass('active', k === cur).toggleClass('done', k < cur); });
      var pct = Math.round(((cur + 1) / total) * 100);
      $('#stepBar').css('width', pct + '%'); $('#stepLabel').text('Step ' + (cur + 1) + ' of ' + total + ' – ' + $('.step-pill em').eq(cur).text()); $('#stepPct').text(pct + '%');
      $('#prevBtn').css('visibility', cur === 0 ? 'hidden' : 'visible');
      $form.toggleClass('on-last', cur === total - 1);
      $('html,body').animate({ scrollTop: 0 }, 150);
    }
    $('#nextBtn').on('click', function () { if (BC.validateScope($steps.eq(cur))) show(cur + 1); else BC.toast('Please fix the highlighted fields to continue.', 'danger'); });
    $('#prevBtn').on('click', function () { show(cur - 1); });
    $('.step-pill').on('click', function () { var t = +$(this).data('go'); if (t <= cur || BC.validateScope($steps.eq(cur))) show(t); });

    $form.on('click', '[data-action]', function () { $('#actionField').val($(this).data('action')); });
    $form.on('submit', function (e) {
      var act = $('#actionField').val();
      if (act !== 'draft') {
        for (var i = 0; i < total; i++) { if (!BC.validateScope($steps.eq(i))) { e.preventDefault(); show(i); BC.toast('Some required fields need attention.', 'danger'); return; } }
      } else if (!$.trim($form.find('[name=title]').val())) { e.preventDefault(); show(0); BC.setError($form.find('[name=title]'), 'Give your document a title.'); return; }
      $form.find('[data-action="' + act + '"]').addClass('loading').wrapInner('<span class="btn-label"></span>');
    });

    /* dynamic add / remove rows */
    var lists = { edu: '#eduList', skill: '#skillList', proj: '#projList', ach: '#achList', hobby: '#hobbyList' };
    $(document).on('click', '[data-add]', function () {
      var k = $(this).data('add'), html = document.getElementById('tpl-' + k).innerHTML;
      var $n = $(html).hide(); $(lists[k]).append($n); $n.slideDown(150).find('input:first').trigger('focus');
    });
    $(document).on('click', '.rm, .rm-inline', function () {
      var $row = $(this).closest('.dyn-row'), $list = $row.parent();
      if ($list.children('.dyn-row').length > 1) $row.slideUp(150, function () { $(this).remove(); });
      else $row.find('input,textarea').val('').end().find('select').prop('selectedIndex', 1);   // keep one blank row
    });

    $('#objective').on('input', function () { $('#objCount').text(this.value.length); }).trigger('input');

    /* CGPA -> percentage */
    function calc() { var c = parseFloat($('#cgpa').val()), f = parseFloat($('#cgpaFactor').val()); var p = c * f;
      $('#cgpaOut').text(isFinite(p) && c >= 0 && c <= 10 ? p.toFixed(2) + '%' : '—'); return p; }
    $('#cgpa,#cgpaFactor').on('input', calc);
    $('#cgpaApply').on('click', function () { var p = calc(); if (!isFinite(p) || p > 100) { BC.toast('Enter a valid CGPA first.', 'danger'); return; }
      $('.edu-pct').last().val(p.toFixed(2)).trigger('change'); BC.toast('Percentage applied to the last education row.', 'success'); });

    show(0);
  }

  /* ---------- customiser: live preview ---------- */
  var $cf = $('#customForm[data-id]');
  if ($cf.length) {
    var timer, reqId = 0, defaults = { template_name: 'classic', font_family: 'Arial', font_size: 'medium', font_color: '#172033', background_color: '#FFFFFF', heading_style: 'bold', text_alignment: 'left' };
    function refresh() {
      var my = ++reqId; $('#liveSpin').addClass('on');
      $.get('customize.php', $cf.serialize().replace(/(^|&)csrf=[^&]*/, '') + '&render=1&id=' + $cf.data('id'))
        .done(function (html) { if (my === reqId) $('#previewHost').html(html); })
        .fail(function () { BC.toast('Could not refresh the preview.', 'danger'); })
        .always(function () { if (my === reqId) $('#liveSpin').removeClass('on'); });
    }
    $cf.on('input change', 'select,input[type=radio],input[type=color]', function () {
      $cf.find('input[type=color]').each(function () { $(this).next('code').text(this.value.toUpperCase()); });
      clearTimeout(timer); timer = setTimeout(refresh, 120);
    });
    $('#resetCustom').on('click', function () {
      $.each(defaults, function (k, v) { var $i = $cf.find('[name=' + k + ']');
        if ($i.is(':radio')) $i.filter('[value="' + v + '"]').prop('checked', true); else $i.val(v); });
      $cf.find('input[type=color]').each(function () { $(this).next('code').text(this.value.toUpperCase()); }); refresh();
    });
  }
});
