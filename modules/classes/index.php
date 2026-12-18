<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM classes WHERE id = ?')->execute([(int) post('id')]);
            flash('success', 'Class deleted.');
        } catch (PDOException $e) {
            flash('danger', 'Cannot delete a class that still has students. Move or deactivate them first.');
        }
        redirect('index.php');
    }
    $id       = (int) post('id');
    $name     = post('class_name');
    $section  = post('section');
    $room     = post('room_number');
    $capacity = (int) post('capacity', '30');
    $subjects = preg_replace('/\s*,\s*/', ', ', post('subjects'));
    if ($name === '' || $section === '' || $capacity < 1) {
        flash('danger', 'Class name, section and a valid capacity are required.');
        redirect($id ? "index.php?edit=$id" : 'index.php');
    }
    try {
        if ($id) {
            $pdo->prepare('UPDATE classes SET class_name=?, section=?, room_number=?, capacity=?, subjects=? WHERE id=?')
                ->execute([$name, $section, $room, $capacity, $subjects, $id]);
            flash('success', 'Class updated.');
        } else {
            $pdo->prepare('INSERT INTO classes (class_name, section, room_number, capacity, subjects) VALUES (?,?,?,?,?)')
                ->execute([$name, $section, $room, $capacity, $subjects]);
            flash('success', 'Class created.');
        }
    } catch (PDOException $e) {
        flash('danger', 'A class with that name and section already exists.');
        redirect($id ? "index.php?edit=$id" : 'index.php');
    }
    redirect('index.php');
}

$editing = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM classes WHERE id = ?'); $s->execute([(int) $_GET['edit']]);
    $editing = $s->fetch() ?: null;
}
$rows = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status='active') AS enrolled
                     FROM classes c ORDER BY c.class_name, c.section")->fetchAll();

$pageTitle = 'Classes & Subjects'; $active = 'classes';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 page-title mb-3">Classes &amp; Subjects</h1>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card"><div class="card-header bg-white fw-semibold"><?= $editing ? 'Edit Class' : 'Add Class' ?></div>
    <div class="card-body">
      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
        <div class="mb-3"><label class="form-label">Class / Grade name</label>
          <input class="form-control" name="class_name" placeholder="Grade 10" value="<?= e($editing['class_name'] ?? '') ?>" maxlength="50" required></div>
        <div class="row"><div class="col-6 mb-3"><label class="form-label">Section</label>
          <input class="form-control" name="section" placeholder="A" value="<?= e($editing['section'] ?? '') ?>" maxlength="20" required></div>
        <div class="col-6 mb-3"><label class="form-label">Room</label>
          <input class="form-control" name="room_number" value="<?= e($editing['room_number'] ?? '') ?>" maxlength="20"></div></div>
        <div class="mb-3"><label class="form-label">Capacity</label>
          <input type="number" min="1" max="200" class="form-control" name="capacity" value="<?= e($editing['capacity'] ?? 30) ?>" required></div>
        <div class="mb-3"><label class="form-label">Subjects <small class="text-muted">(comma separated)</small></label>
          <textarea class="form-control" name="subjects" rows="2" placeholder="Mathematics, English, Science"><?= e($editing['subjects'] ?? '') ?></textarea></div>
        <button class="btn btn-primary"><?= $editing ? 'Update' : 'Create' ?></button>
        <?php if ($editing): ?><a class="btn btn-outline-secondary" href="index.php">Cancel</a><?php endif; ?>
      </form>
    </div></div>
  </div>
  <div class="col-lg-8">
    <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Class</th><th>Section</th><th>Room</th><th>Enrolled</th><th>Subjects</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="fw-semibold"><?= e($r['class_name']) ?></td><td><?= e($r['section']) ?></td><td><?= e($r['room_number']) ?></td>
          <td><span class="badge <?= $r['enrolled'] >= $r['capacity'] ? 'bg-danger' : 'bg-success' ?>"><?= (int) $r['enrolled'] ?> / <?= (int) $r['capacity'] ?></span></td>
          <td class="small"><?= e($r['subjects']) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $r['id'] ?>"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" data-confirm="Delete this class?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No classes yet — add one to get started.</td></tr><?php endif; ?>
      </tbody></table></div></div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
