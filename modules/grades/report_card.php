<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$pdo = db();
$terms = ACADEMIC_TERMS;
$studentId = (int) ($_GET['student_id'] ?? 0);
$term = $_GET['term'] ?? 'Term 1';
if (!in_array($term, $terms, true)) $term = 'Term 1';

$all = $pdo->query("SELECT s.id, s.student_code, s.first_name, s.last_name, c.class_name, c.section
                    FROM students s JOIN classes c ON c.id = s.class_id WHERE s.status='active'
                    ORDER BY c.class_name, c.section, s.first_name")->fetchAll();

$student = null; $rows = []; $avg = null;
if ($studentId) {
    $st = $pdo->prepare('SELECT s.*, c.class_name, c.section FROM students s JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
    $st->execute([$studentId]); $student = $st->fetch();
    if ($student) {
        $g = $pdo->prepare('SELECT subject_name, score FROM grades WHERE student_id = ? AND term = ? ORDER BY subject_name');
        $g->execute([$studentId, $term]); $rows = $g->fetchAll();
        if ($rows) $avg = array_sum(array_column($rows, 'score')) / count($rows);
    }
}

$pageTitle = 'Report Card'; $active = 'report';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 page-title mb-3 d-print-none">Student Report Card</h1>
<form class="row g-2 mb-3 d-print-none" method="get">
  <div class="col-md-5"><select class="form-select" name="student_id" required><option value="">— Select student —</option>
    <?php foreach ($all as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $studentId === (int) $s['id'] ? 'selected' : '' ?>>
      <?= e($s['class_name'] . ' ' . $s['section'] . ' · ' . $s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['student_code'] . ')') ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="term"><?php foreach ($terms as $t): ?><option <?= $term === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Generate</button></div>
  <?php if ($student): ?><div class="col-md-2"><button type="button" class="btn btn-outline-secondary w-100" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></div><?php endif; ?>
</form>

<?php if ($student): ?>
<div class="card report-card"><div class="card-body p-4">
  <div class="text-center border-bottom pb-3 mb-3">
    <h2 class="h4 fw-bold mb-0">School Management System</h2>
    <div class="text-muted">Student Report Card — <?= e($term) ?></div>
  </div>
  <div class="row mb-3">
    <div class="col-sm-6"><strong>Name:</strong> <?= e($student['first_name'] . ' ' . $student['last_name']) ?><br><strong>Student code:</strong> <?= e($student['student_code']) ?><br><strong>Gender:</strong> <?= e($student['gender']) ?></div>
    <div class="col-sm-6"><strong>Class:</strong> <?= e($student['class_name'] . ' - ' . $student['section']) ?><br><strong>Date of birth:</strong> <?= e($student['dob']) ?></div>
  </div>
  <table class="table table-bordered align-middle">
    <thead class="table-light"><tr><th>Subject</th><th class="text-end">Score (%)</th><th class="text-center">Grade</th><th class="text-center">Result</th></tr></thead><tbody>
    <?php foreach ($rows as $r): [$l, $p] = grade_for((float) $r['score']); ?>
      <tr><td><?= e($r['subject_name']) ?></td><td class="text-end"><?= number_format((float) $r['score'], 2) ?></td>
        <td class="text-center fw-bold"><?= e($l) ?></td><td class="text-center"><span class="badge <?= $p ? 'bg-success' : 'bg-danger' ?>"><?= $p ? 'Pass' : 'Fail' ?></span></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-3">No grades recorded for <?= e($term) ?>.</td></tr><?php endif; ?>
    </tbody>
    <?php if ($avg !== null): [$ol, $op] = grade_for($avg); ?>
    <tfoot class="table-light"><tr class="fw-bold"><td>Overall average</td><td class="text-end"><?= number_format($avg, 2) ?></td><td class="text-center"><?= e($ol) ?></td>
      <td class="text-center"><span class="badge <?= $op ? 'bg-success' : 'bg-danger' ?>"><?= $op ? 'Good Standing (Promoted)' : 'Academic Warning' ?></span></td></tr></tfoot>
    <?php endif; ?>
  </table>
  <div class="small text-muted">Grading scale: A (90–100) · B (80–89.9) · C (70–79.9) · D (60–69.9) · F (&lt;60) · Pass mark: 60%. Generated <?= date('j M Y') ?>.</div>
  <div class="row mt-5 pt-3 text-center small"><div class="col-6 border-top mx-auto" style="max-width:220px">Class Teacher</div><div class="col-6 border-top mx-auto" style="max-width:220px">Principal</div></div>
</div></div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
