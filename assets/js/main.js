// Client-side validation & UI handlers
(function () {
  document.querySelectorAll('form.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!form.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
      form.classList.add('was-validated');
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  document.querySelectorAll('[data-mark-all]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var status = btn.getAttribute('data-mark-all');
      document.querySelectorAll('input[type=radio][value="' + status + '"]').forEach(function (r) { r.checked = true; });
    });
  });

  document.querySelectorAll('input.score-input').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var v = parseFloat(inp.value);
      inp.classList.toggle('is-invalid', inp.value !== '' && (isNaN(v) || v < 0 || v > 100));
    });
  });
})();
