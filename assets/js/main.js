/* BioCraft – global behaviours: loader, toasts, sidebar, password toggle, button spinners, counters */
window.BC = window.BC || {};
BC.toast = function (msg, type) {
  type = type || 'info';
  var icon = { success: 'check-circle-fill', danger: 'exclamation-triangle-fill', info: 'info-circle-fill' }[type] || 'info-circle-fill';
  var $t = $('<div class="bc-toast ' + type + '"><i class="bi bi-' + icon + '"></i><div></div></div>');
  $t.find('div').text(msg);
  $('#toastWrap').append($t);
  setTimeout(function () { $t.addClass('out'); setTimeout(function () { $t.remove(); }, 350); }, 4200);
};
$(window).on('load pageshow', function () { $('#pageLoader').addClass('hide'); $('.btn.loading').removeClass('loading'); });
setTimeout(function () { $('#pageLoader').addClass('hide'); }, 2500);
$(function () {
  (window.FLASH || []).forEach(function (f) { BC.toast(f[1], f[0]); });
  $('#sidebarToggle, #sideBackdrop').on('click', function () { $('#sidebar').toggleClass('open'); $('#sideBackdrop').toggleClass('show'); });
  $(document).on('click', '.pw-toggle', function () {
    var $i = $(this).siblings('input'), show = $i.attr('type') === 'password';
    $i.attr('type', show ? 'text' : 'password'); $(this).find('i').toggleClass('bi-eye bi-eye-slash');
  });
  // animated counters on the landing page
  $('[data-count]').each(function () {
    var $el = $(this), end = +$el.data('count'), n = 0, step = Math.max(1, Math.ceil(end / 40));
    var iv = setInterval(function () { n = Math.min(end, n + step); $el.text(n); if (n >= end) clearInterval(iv); }, 30);
  });
  $('.site-nav a[href^="#"]').on('click', function () { $('#nav').collapse && $('#nav').removeClass('show'); });
});
