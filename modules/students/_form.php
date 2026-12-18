<?php
/** Shared create/edit form. Expects $s (array), $classes (array), $title (string). */
?>
<h1 class="h3 page-title mb-3"><?= e($title) ?></h1>
<div class="card" style="max-width:720px"><div class="card-body">
<form method="post" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <div class="row">
    <?php if (!empty($s['student_code'])): ?>
    <div class="col-12 mb-3"><label class="form-label">Student code</label><input class="form-control" value="<?= e($s['student_code']) ?>" disabled></div>
    <?php endif; ?>
    <div class="col-md-6 mb-3"><label class="form-label">First name</label><input class="form-control" name="first_name" value="<?= e($s['first_name']) ?>" maxlength="50" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Last name</label><input class="form-control" name="last_name" value="<?= e($s['last_name']) ?>" maxlength="50" required></div>
    <div class="col-md-4 mb-3"><label class="form-label">Date of birth</label><input type="date" class="form-control" name="dob" value="<?= e($s['dob']) ?>" max="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-4 mb-3"><label class="form-label">Gender</label>
      <select class="form-select" name="gender" required>
        <option value="">— Select gender —</option>
        <?php foreach (['Female', 'Male', 'Other'] as $g): ?>
          <option value="<?= $g ?>" <?= ($s['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="col-md-4 mb-3"><label class="form-label">Class</label>
      <select class="form-select" name="class_id" required>
        <option value="">— Select class —</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $s['class_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section'] . ' (' . (int) $c['enrolled'] . '/' . (int) $c['capacity'] . ')') ?></option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
</form></div></div>
