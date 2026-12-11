<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$rows = db()->query("SELECT t.*, u.username FROM teachers t LEFT JOIN users u ON u.id = t.user_id ORDER BY t.last_name, t.first_name")->fetchAll();
$pageTitle = 'Teachers'; $active = 'teachers';
require __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 page-title mb-0">Teaching Faculty</h1>
  <a class="btn btn-primary" href="manage.php"><i class="bi bi-plus-lg"></i> Add Teacher</a>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Specialty</th><th>Login</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $t): ?>
    <tr>
      <td class="fw-semibold"><?= e($t['first_name'] . ' ' . $t['last_name']) ?></td>
      <td><?= e($t['email']) ?></td><td><?= e($t['phone']) ?></td><td><?= e($t['specialty']) ?></td>
      <td><?= $t['username'] ? '<span class="badge bg-success">' . e($t['username']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-primary" href="manage.php?id=<?= (int) $t['id'] ?>"><i class="bi bi-pencil"></i></a>
        <form method="post" action="manage.php" class="d-inline" data-confirm="Delete this teacher record?">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
          <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
      </td>
    </tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No teachers registered yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
