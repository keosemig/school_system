// Client-side validation, UI handlers & batch interactions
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

  var attForm = document.querySelector('form[data-attendance-form]');
  function updateAttendanceCounts() {
    if (!attForm) return;
    var counts = { Present: 0, Late: 0, Absent: 0 };
    attForm.querySelectorAll('input[type=radio]:checked').forEach(function (r) {
      if (Object.prototype.hasOwnProperty.call(counts, r.value)) counts[r.value]++;
    });
    Object.keys(counts).forEach(function (key) {
      var el = attForm.querySelector('[data-att-count="' + key + '"]');
      if (el) el.textContent = counts[key];
    });
  }

  if (attForm) {
    attForm.addEventListener('change', function (ev) {
      if (ev.target && ev.target.type === 'radio') updateAttendanceCounts();
    });
  }

  document.querySelectorAll('[data-mark-all]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var status = btn.getAttribute('data-mark-all');
      document.querySelectorAll('input[type=radio][value="' + status + '"]').forEach(function (r) { r.checked = true; });
      updateAttendanceCounts();
    });
  });

  function gradeFor(score) {
    if (score >= 90) return { letter: 'A', pass: true };
    if (score >= 80) return { letter: 'B', pass: true };
    if (score >= 70) return { letter: 'C', pass: true };
    if (score >= 60) return { letter: 'D', pass: true };
    return { letter: 'F', pass: false };
  }

  document.querySelectorAll('input.score-input').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var raw = inp.value.trim();
      var v = parseFloat(raw);
      var invalid = raw !== '' && (isNaN(v) || v < 0 || v > 100);
      inp.classList.toggle('is-invalid', invalid);
      var row = inp.closest('tr');
      var cell = row ? row.querySelector('[data-grade-cell]') : null;
      if (!cell) return;
      if (raw === '' || invalid) {
        cell.innerHTML = '';
      } else {
        var g = gradeFor(v);
        cell.innerHTML = '<span class="badge ' + (g.pass ? 'bg-success' : 'bg-danger') + '">' + g.letter + '</span>';
      }
    });
  });
})();
