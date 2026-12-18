<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$pdo = db();
$classes = $pdo->query('SELECT id, class_name, section FROM classes ORDER BY class_name, section')->fetchAll();

$classId = (int) ($_REQUEST['class_id'] ?? 0);
$date    = $_REQUEST['date'] ?? date('Y-m-d');
$dObj    = DateTime::createFromFormat('Y-m-d', $date);
if (!$dObj || $dObj->format('Y-m-d') !== $date || $date > date('Y-m-d')) $date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $classId) {
    csrf_verify();
    $allowed = ['Present', 'Absent', 'Late'];
    $ids = $pdo->prepare("SELECT id FROM students WHERE class_id = ? AND status = 'active'");
    $ids->execute([$classId]);
    $valid = array_column($ids->fetchAll(), 'id');
    $statuses = $_POST['status'] ?? [];
    $ins = $pdo->prepare('INSERT INTO attendance (student_id, class_id, date, status) VALUES (?,?,?,?)
                          ON DUPLICATE KEY UPDATE status = VALUES(status), class_id = VALUES(class_id)');
    $pdo->beginTransaction();
    $n = 0;
    foreach ($statuses as $sid => $stat) {
        if (in_array((int) $sid, array_map('intval', $valid), true) && in_array($stat, $allowed, true)) {
            $ins->execute([(int) $sid, $classId, $date, $stat]); $n++;
        }
    }
    $pdo->commit();
    flash('success', "Attendance saved for $n student(s) on " . date('j M Y', strtotime($date)) . '.');
    redirect('mark.php?class_id=' . $classId . '&date=' . $date);
}

$roster = []; $existing = [];
if ($classId) {
    $r = $pdo->prepare("SELECT id, student_code, first_name, last_name FROM students WHERE class_id = ? AND status='active' ORDER BY first_name, last_name");
    $r->execute([$classId]); $roster = $r->fetchAll();
    $e = $pdo->prepare('SELECT a.student_id, a.status FROM attendance a JOIN students s ON s.id = a.student_id WHERE s.class_id = ? AND a.date = ?');
    $e->execute([$classId, $date]);
    foreach ($e->fetchAll() as $row) $existing[$row['student_id']] = $row['status'];
}

$pageTitle = 'Mark Attendance'; $active = 'attendance';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 page-title mb-3">Mark Attendance</h1>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><select class="form-select" name="class_id" required>
    <option value="">— Select class —</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input type="date" class="form-control" name="date" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>" required></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Load roster</button></div>
</form>

<?php if ($classId && $roster):
  $counts = ['Present' => 0, 'Late' => 0, 'Absent' => 0];
  foreach ($roster as $s) {
      $st = $existing[$s['id']] ?? 'Present';
      if (isset($counts[$st])) $counts[$st]++;
  }
?>
<form method="post" data-attendance-form>
  <?= csrf_field() ?><input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
  <div class="card">
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <div>
        <span class="fw-semibold"><?= count($roster) ?> students — <?= e(date('l, j F Y', strtotime($date))) ?></span>
        <div class="d-inline-flex gap-1 ms-2 align-middle">
          <span class="badge bg-success">Present: <span data-att-count="Present"><?= $counts['Present'] ?></span></span>
          <span class="badge bg-warning text-dark">Late: <span data-att-count="Late"><?= $counts['Late'] ?></span></span>
          <span class="badge bg-danger">Absent: <span data-att-count="Absent"><?= $counts['Absent'] ?></span></span>
        </div>
      </div>
      <span><button type="button" class="btn btn-sm btn-outline-success" data-mark-all="Present">Mark All Present</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-mark-all="Absent">All Absent</button></span>
    </div>
    <div class="table-responsive"><table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>Code</th><th>Student</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($roster as $s): $cur = $existing[$s['id']] ?? 'Present'; ?>
        <tr>
          <td><code><?= e($s['student_code']) ?></code></td>
          <td class="fw-semibold"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
          <td>
            <?php foreach (['Present' => 'success', 'Late' => 'warning', 'Absent' => 'danger'] as $opt => $col): $rid = "s{$s['id']}_$opt"; ?>
              <input type="radio" class="btn-check" name="status[<?= (int) $s['id'] ?>]" id="<?= $rid ?>" value="<?= $opt ?>" <?= $cur === $opt ? 'checked' : '' ?>>
              <label class="btn btn-sm btn-outline-<?= $col ?>" for="<?= $rid ?>"><?= $opt ?></label>
            <?php endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
    <div class="card-footer bg-white"><button class="btn btn-primary"><i class="bi bi-save"></i> Save attendance</button></div>
  </div>
</form>
<?php elseif ($classId): ?>
  <div class="alert alert-info">This class has no active students.</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
