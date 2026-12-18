<?php
require_once __DIR__ . '/includes/auth_check.php';
$pdo = db();

$students = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
$teachers = (int) $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();
$classes  = (int) $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();

$a = $pdo->query("SELECT COUNT(*) AS total, SUM(status IN ('Present','Late')) AS attended
                  FROM attendance WHERE date = CURDATE()")->fetch();
$attPct = ((int) $a['total'] > 0) ? round(((int) $a['attended'] / (int) $a['total']) * 100, 1) : null;

$byClass = $pdo->query("SELECT c.class_name, c.section, c.capacity, COUNT(s.id) AS n
                        FROM classes c LEFT JOIN students s ON s.class_id = c.id AND s.status = 'active'
                        GROUP BY c.id ORDER BY c.class_name, c.section")->fetchAll();

$recentStudents = $pdo->query("SELECT s.id, s.student_code, s.first_name, s.last_name, s.gender, s.created_at, c.class_name, c.section
                               FROM students s JOIN classes c ON c.id = s.class_id
                               WHERE s.status = 'active'
                               ORDER BY s.created_at DESC, s.id DESC LIMIT 5")->fetchAll();

$pageTitle = 'Dashboard'; $active = 'dashboard';
require __DIR__ . '/includes/header.php';

$cards = [
    ['Active Students', $students, 'bi-people-fill', 'bg-primary'],
    ['Teaching Faculty', $teachers, 'bi-person-workspace', 'bg-success'],
    ['Classes / Grades', $classes, 'bi-diagram-3-fill', 'bg-warning'],
    ["Today's Attendance", $attPct === null ? 'N/A' : $attPct . '%', 'bi-calendar-check-fill', 'bg-info'],
];
?>
<h1 class="h3 page-title mb-1">Dashboard</h1>
<p class="text-muted">Welcome back, <?= e($_SESSION['username']) ?>. Here is today's overview — <?= date('l, j F Y') ?>.</p>

<div class="row g-3 mb-4">
  <?php foreach ($cards as [$label, $val, $icon, $bg]): ?>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="card stat-card"><div class="card-body d-flex align-items-center gap-3">
        <div class="icon <?= $bg ?>"><i class="bi <?= $icon ?>"></i></div>
        <div><div class="text-muted small"><?= e($label) ?></div><div class="fs-3 fw-bold"><?= e($val) ?></div></div>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card"><div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Recent Student Enrollments</span>
        <?php if (is_admin()): ?><a class="small text-decoration-none" href="<?= BASE_URL ?>/modules/students/index.php">View all</a><?php endif; ?>
      </div>
      <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
        <thead class="table-light"><tr><th>Code</th><th>Student</th><th>Class</th><th>Gender</th></tr></thead>
        <tbody>
        <?php foreach ($recentStudents as $rs): ?>
          <tr>
            <td><code><?= e($rs['student_code']) ?></code></td>
            <td class="fw-semibold"><?= e($rs['first_name'] . ' ' . $rs['last_name']) ?></td>
            <td><?= e($rs['class_name'] . ' - ' . $rs['section']) ?></td>
            <td><?= e($rs['gender']) ?></td>
          </tr>
        <?php endforeach; if (!$recentStudents): ?><tr><td colspan="4" class="text-center text-muted py-3">No students enrolled yet.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card"><div class="card-header bg-white fw-semibold">Quick Actions</div>
      <div class="list-group list-group-flush">
        <?php if (is_admin()): ?>
        <a class="list-group-item list-group-item-action" href="<?= BASE_URL ?>/modules/students/create.php"><i class="bi bi-person-plus me-2"></i>Register a student</a>
        <a class="list-group-item list-group-item-action" href="<?= BASE_URL ?>/modules/teachers/manage.php"><i class="bi bi-person-workspace me-2"></i>Add teaching faculty</a>
        <a class="list-group-item list-group-item-action" href="<?= BASE_URL ?>/modules/classes/index.php"><i class="bi bi-diagram-3 me-2"></i>Manage classes &amp; sections</a>
        <?php endif; ?>
        <a class="list-group-item list-group-item-action" href="<?= BASE_URL ?>/modules/attendance/mark.php"><i class="bi bi-calendar-check me-2"></i>Mark today's attendance</a>
        <a class="list-group-item list-group-item-action" href="<?= BASE_URL ?>/modules/grades/enter.php"><i class="bi bi-pencil-square me-2"></i>Enter grades</a>
        <a class="list-group-item list-group-item-action" href="<?= BASE_URL ?>/modules/grades/report_card.php"><i class="bi bi-file-earmark-text me-2"></i>Generate a report card</a>
      </div>
    </div>
  </div>
</div>

<div class="card"><div class="card-header bg-white fw-semibold">Enrollment by Class</div>
  <div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead class="table-light"><tr><th>Class</th><th>Section</th><th class="text-end">Enrolled / Capacity</th></tr></thead>
    <tbody>
    <?php foreach ($byClass as $r): ?>
      <tr>
        <td><?= e($r['class_name']) ?></td>
        <td><?= e($r['section']) ?></td>
        <td class="text-end"><span class="badge <?= (int) $r['n'] >= (int) $r['capacity'] ? 'bg-danger' : 'bg-success' ?>"><?= (int) $r['n'] ?> / <?= (int) $r['capacity'] ?></span></td>
      </tr>
    <?php endforeach; if (!$byClass): ?><tr><td colspan="3" class="text-center text-muted py-3">No classes yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
