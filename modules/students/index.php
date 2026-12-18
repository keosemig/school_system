<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();
$q = trim($_GET['q'] ?? ''); $cid = (int) ($_GET['class_id'] ?? 0); $status = $_GET['status'] ?? 'active';
if (!in_array($status, ['active', 'inactive', 'all'], true)) $status = 'active';

$sql = "SELECT s.*, c.class_name, c.section FROM students s JOIN classes c ON c.id = s.class_id WHERE 1=1";
$args = [];
if ($status !== 'all') { $sql .= ' AND s.status = ?'; $args[] = $status; }
if ($cid)  { $sql .= ' AND s.class_id = ?'; $args[] = $cid; }
if ($q !== '') { $sql .= ' AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_code LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$sql .= ' ORDER BY s.student_code';
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
$classes = $pdo->query('SELECT id, class_name, section FROM classes ORDER BY class_name, section')->fetchAll();

$pageTitle = 'Students'; $active = 'students';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">Students</h1>
  <a class="btn btn-primary" href="create.php"><i class="bi bi-person-plus"></i> Add Student</a>
</div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" name="q" placeholder="Search name or code…" value="<?= e($q) ?>"></div>
  <div class="col-md-3"><select class="form-select" name="class_id"><option value="0">All classes</option>
    <?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $cid === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="status">
    <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'] as $k => $v): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filter</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Gender</th><th>Class</th><th>DOB</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): ?>
    <tr>
      <td><code><?= e($s['student_code']) ?></code></td>
      <td class="fw-semibold"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
      <td><?= e($s['gender']) ?></td>
      <td><?= e($s['class_name'] . ' - ' . $s['section']) ?></td>
      <td><?= e($s['dob']) ?></td>
      <td><span class="badge <?= $s['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= e($s['status']) ?></span></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" title="Report card" href="../grades/report_card.php?student_id=<?= (int) $s['id'] ?>"><i class="bi bi-file-earmark-text"></i></a>
        <a class="btn btn-sm btn-outline-primary" title="Edit" href="edit.php?id=<?= (int) $s['id'] ?>"><i class="bi bi-pencil"></i></a>
        <form method="post" action="delete.php" class="d-inline" data-confirm="<?= $s['status'] === 'active' ? 'Deactivate this student?' : 'Reactivate this student?' ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <input type="hidden" name="to" value="<?= $s['status'] === 'active' ? 'inactive' : 'active' ?>">
          <button class="btn btn-sm <?= $s['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $s['status'] === 'active' ? 'Deactivate' : 'Reactivate' ?>">
            <i class="bi <?= $s['status'] === 'active' ? 'bi-person-x' : 'bi-person-check' ?>"></i></button></form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No students match your filters.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<div class="text-muted small mt-2"><?= count($rows) ?> record(s)</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
