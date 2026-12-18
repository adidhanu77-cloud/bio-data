/* BioCraft – client-side validation (jQuery). Rules are driven by data-required / data-type attributes. */
window.BC = window.BC || {};
BC.rules = {
  name:    function (v) { return /^[A-Za-z .'-]{2,100}$/.test(v) || 'Enter a valid name (letters only).'; },
  email:   function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Enter a valid email address.'; },
  mobile:  function (v) { return /^\+?[0-9]{10,13}$/.test(v) || 'Enter a valid number (10–13 digits).'; },
  password:function (v) { return (v.length >= 8 && /[A-Za-z]/.test(v) && /[0-9]/.test(v)) || 'Use 8+ characters with letters and numbers.'; },
  dob:     function (v) { var d = new Date(v), now = new Date(); if (isNaN(d)) return 'Enter a valid date.';
              var age = (now - d) / 31557600000; return (age >= 10 && age <= 100) || 'Date of birth must be a valid past date (age 10–100).'; },
  year:    function (v) { return (/^\d{4}$/.test(v) && v >= 1950 && v <= new Date().getFullYear() + 6) || 'Enter a valid 4-digit year.'; },
  percent: function (v) { return (!isNaN(v) && v >= 0 && v <= 100) || 'Enter a value between 0 and 100.'; },
  url:     function (v) { return /^https?:\/\/\S+\.\S+/i.test(v) || 'Link must start with http:// or https://'; }
};
BC.setError = function ($f, msg) {
  var $box = $f.closest('.field'); if (!$box.length) return !msg;
  var $fb = $box.find('.invalid-feedback').first();
  if (!$fb.length) $fb = $('<div class="invalid-feedback"></div>').appendTo($box);
  $f.toggleClass('is-invalid', !!msg); $fb.text(msg || ''); return !msg;
};
BC.checkField = function ($f) {
  var v = $.trim($f.val() || ''), t = $f.data('type');
  if (!v) return BC.setError($f, $f.is('[data-required]') ? 'This field is required.' : '');
  if (t === 'confirm') { var $pw = $f.closest('form').find('[data-type=password]').first(); return BC.setError($f, $f.val() === $pw.val() ? '' : 'Passwords do not match.'); }
  if (t && BC.rules[t]) { var r = BC.rules[t](t === 'password' ? $f.val() : v); return BC.setError($f, r === true ? '' : r); }
  return BC.setError($f, '');
};
BC.validateScope = function ($scope) {
  var ok = true, $first = null;
  $scope.find('input,select,textarea').filter('[data-required],[data-type]').each(function () {
    if ($(this).is(':hidden') && !$(this).closest('.step').length) return;
    if (!BC.checkField($(this))) { ok = false; if (!$first) $first = $(this); }
  });
  if ($first) $first.trigger('focus');
  return ok;
};
BC.strength = function (pw) {
  var s = 0; if (pw.length >= 8) s++; if (pw.length >= 12) s++; if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) s++; if (/[0-9]/.test(pw)) s++; if (/[^A-Za-z0-9]/.test(pw)) s++;
  return Math.min(s, 4);
};
$(function () {
  $(document).on('blur change', '[data-required],[data-type]', function () { if ($(this).closest('#bioForm').length && !$(this).val()) return BC.setError($(this), ''); BC.checkField($(this)); });
  $(document).on('input', '.is-invalid', function () { BC.checkField($(this)); });
  $(document).on('input', '[data-type=password]', function () {
    var s = BC.strength($(this).val()), L = ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'], C = ['#dc2626', '#dc2626', '#f59e0b', '#84cc16', '#16a34a'];
    $('#strengthFill').css({ width: ($(this).val() ? (s + 1) * 20 : 0) + '%', background: C[s] }); $('#strengthText').text($(this).val() ? L[s] : 'Enter a password');
  });
  // generic forms (register, login, profile, password, forgot)
  $('form.js-loading').not('#bioForm,#customForm').on('submit', function (e) {
    if (!BC.validateScope($(this))) { e.preventDefault(); BC.toast('Please correct the highlighted fields.', 'danger'); return; }
    $(this).find('button[type=submit],button:not([type])').first().addClass('loading');
  });
});
