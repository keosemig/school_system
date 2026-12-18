<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$pdo = db();
$classes = $pdo->query('SELECT id, class_name, section, subjects FROM classes ORDER BY class_name, section')->fetchAll();
$terms = ACADEMIC_TERMS;

$classId = (int) ($_REQUEST['class_id'] ?? 0);
$term    = $_REQUEST['term'] ?? 'Term 1';
if (!in_array($term, $terms, true)) $term = 'Term 1';
$subject = trim((string) ($_REQUEST['subject'] ?? ''));

$subjectOptions = [];
foreach ($classes as $c) if ($c['id'] == $classId && $c['subjects'] !== '') $subjectOptions = array_values(array_filter(array_map('trim', explode(',', $c['subjects'])), fn($v) => $v !== ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $classId && $subject !== '') {
    csrf_verify();
    $v = $pdo->prepare("SELECT id FROM students WHERE class_id = ? AND status = 'active'");
    $v->execute([$classId]);
    $valid = array_map('intval', array_column($v->fetchAll(), 'id'));
    $ins = $pdo->prepare('INSERT INTO grades (student_id, subject_name, term, score) VALUES (?,?,?,?)
                          ON DUPLICATE KEY UPDATE score = VALUES(score)');
    $del = $pdo->prepare('DELETE FROM grades WHERE student_id = ? AND subject_name = ? AND term = ?');
    $saved = 0; $bad = 0;
    $pdo->beginTransaction();
    foreach (($_POST['score'] ?? []) as $sid => $val) {
        $sid = (int) $sid; $val = trim((string) $val);
        if (!in_array($sid, $valid, true)) continue;
        if ($val === '') { $del->execute([$sid, $subject, $term]); continue; }
        if (!is_numeric($val) || $val < 0 || $val > 100) { $bad++; continue; }
        $ins->execute([$sid, $subject, $term, round((float) $val, 2)]); $saved++;
    }
    $pdo->commit();
    flash($bad ? 'warning' : 'success', "$saved score(s) saved." . ($bad ? " $bad invalid value(s) skipped (scores must be 0–100)." : ''));
    redirect('enter.php?' . http_build_query(['class_id' => $classId, 'term' => $term, 'subject' => $subject]));
}

$roster = []; $scores = [];
if ($classId && $subject !== '') {
    $r = $pdo->prepare("SELECT id, student_code, first_name, last_name FROM students WHERE class_id = ? AND status='active' ORDER BY first_name, last_name");
    $r->execute([$classId]); $roster = $r->fetchAll();
    $g = $pdo->prepare('SELECT g.student_id, g.score FROM grades g JOIN students s ON s.id = g.student_id WHERE s.class_id = ? AND g.subject_name = ? AND g.term = ?');
    $g->execute([$classId, $subject, $term]);
    foreach ($g->fetchAll() as $row) $scores[$row['student_id']] = $row['score'];
}

$pageTitle = 'Enter Grades'; $active = 'grades';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 page-title mb-3">Enter Grades</h1>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-3"><select class="form-select" name="class_id" required onchange="this.form.subject.value='';this.form.submit()">
    <option value="">— Class —</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="term"><?php foreach ($terms as $t): ?><option <?= $term === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><input class="form-control" name="subject" list="subjects" placeholder="Subject" value="<?= e($subject) ?>" maxlength="50" required>
    <datalist id="subjects"><?php foreach ($subjectOptions as $o): ?><option value="<?= e($o) ?>"><?php endforeach; ?></datalist></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Load</button></div>
</form>

<?php if ($classId && $subject !== '' && $roster): ?>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="term" value="<?= e($term) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>">
  <div class="card">
    <div class="card-header bg-white fw-semibold"><?= e($subject) ?> — <?= e($term) ?> <span class="text-muted fw-normal small">(score out of 100; pass mark 60)</span></div>
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>Code</th><th>Student</th><th style="width:180px">Score</th><th>Grade</th></tr></thead><tbody>
      <?php foreach ($roster as $s): $sc = $scores[$s['id']] ?? null; ?>
        <tr><td><code><?= e($s['student_code']) ?></code></td><td class="fw-semibold"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
          <td><input type="number" class="form-control score-input" name="score[<?= (int) $s['id'] ?>]" min="0" max="100" step="0.01" value="<?= $sc !== null ? e($sc) : '' ?>"></td>
          <td data-grade-cell><?php if ($sc !== null): [$l, $p] = grade_for((float) $sc); ?><span class="badge <?= $p ? 'bg-success' : 'bg-danger' ?>"><?= e($l) ?></span><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <div class="card-footer bg-white"><button class="btn btn-primary"><i class="bi bi-save"></i> Save scores</button></div>
  </div>
</form>
<?php elseif ($classId && $subject !== ''): ?><div class="alert alert-info">This class has no active students.</div>
<?php else: ?><div class="alert alert-secondary">Choose a class, term and subject to begin entering scores.</div><?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
