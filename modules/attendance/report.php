<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$pdo = db();
$classes = $pdo->query('SELECT id, class_name, section FROM classes ORDER BY class_name, section')->fetchAll();
$classId = (int) ($_GET['class_id'] ?? 0);
$month   = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
$from = $month . '-01'; $to = date('Y-m-t', strtotime($from));

$perStudent = []; $perDay = [];
if ($classId) {
    $q = $pdo->prepare("SELECT s.student_code, s.first_name, s.last_name,
            COALESCE(SUM(a.status='Present'), 0) AS p, COALESCE(SUM(a.status='Late'), 0) AS l, COALESCE(SUM(a.status='Absent'), 0) AS ab, COUNT(a.id) AS total
        FROM students s LEFT JOIN attendance a ON a.student_id = s.id AND a.date BETWEEN ? AND ?
        WHERE s.class_id = ? AND s.status = 'active' GROUP BY s.id ORDER BY s.first_name, s.last_name");
    $q->execute([$from, $to, $classId]); $perStudent = $q->fetchAll();

    $d = $pdo->prepare("SELECT date, SUM(status IN ('Present','Late')) AS att, COUNT(*) AS total
        FROM attendance WHERE class_id = ? AND date BETWEEN ? AND ? GROUP BY date ORDER BY date");
    $d->execute([$classId, $from, $to]); $perDay = $d->fetchAll();
}
function pct($a, $t) { return $t > 0 ? round($a / $t * 100, 1) : null; }

$pageTitle = 'Attendance Report'; $active = 'att_report';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 page-title mb-1">Attendance Report</h1>
<p class="text-muted small">Attendance % counts <em>Present</em> and <em>Late</em> as attended.</p>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><select class="form-select" name="class_id" required><option value="">— Select class —</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input type="month" class="form-control" name="month" value="<?= e($month) ?>"></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">View</button></div>
</form>
<?php if ($classId): ?>
<div class="row g-3">
  <div class="col-lg-8"><div class="card"><div class="card-header bg-white fw-semibold">Per student — <?= e(date('F Y', strtotime($from))) ?></div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Student</th><th class="text-center">Present</th><th class="text-center">Late</th><th class="text-center">Absent</th><th style="width:30%">Attendance</th></tr></thead><tbody>
      <?php foreach ($perStudent as $r): $p = pct($r['p'] + $r['l'], $r['total']); ?>
        <tr><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?><div class="small text-muted"><?= e($r['student_code']) ?></div></td>
          <td class="text-center"><?= (int) $r['p'] ?></td><td class="text-center"><?= (int) $r['l'] ?></td><td class="text-center"><?= (int) $r['ab'] ?></td>
          <td><?php if ($p === null): ?><span class="text-muted">No records</span><?php else: ?>
            <div class="progress" style="height:20px"><div class="progress-bar <?= $p >= 90 ? 'bg-success' : ($p >= 75 ? 'bg-warning' : 'bg-danger') ?>" style="width:<?= $p ?>%"><?= $p ?>%</div></div><?php endif; ?></td></tr>
      <?php endforeach; if (!$perStudent): ?><tr><td colspan="5" class="text-center text-muted py-3">No active students.</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
  <div class="col-lg-4"><div class="card"><div class="card-header bg-white fw-semibold">Daily summary</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead class="table-light"><tr><th>Date</th><th class="text-end">Attended</th><th class="text-end">%</th></tr></thead><tbody>
      <?php foreach ($perDay as $r): ?><tr><td><?= e(date('D j M', strtotime($r['date']))) ?></td><td class="text-end"><?= (int) $r['att'] ?>/<?= (int) $r['total'] ?></td><td class="text-end"><?= pct($r['att'], $r['total']) ?>%</td></tr>
      <?php endforeach; if (!$perDay): ?><tr><td colspan="3" class="text-center text-muted py-3">No attendance recorded.</td></tr><?php endif; ?>
      </tbody></table></div></div></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
