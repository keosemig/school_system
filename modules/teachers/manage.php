<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'delete') {
        $s = $pdo->prepare('SELECT user_id FROM teachers WHERE id = ?'); $s->execute([(int) post('id')]);
        $uid = $s->fetchColumn();
        $pdo->prepare('DELETE FROM teachers WHERE id = ?')->execute([(int) post('id')]);
        if ($uid) $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'")->execute([$uid]);
        flash('success', 'Teacher deleted.');
        redirect('index.php');
    }

    $id = (int) post('id');
    $first = post('first_name'); $last = post('last_name'); $email = post('email');
    $phone = post('phone'); $spec = post('specialty');
    $username = post('username'); $password = (string) ($_POST['password'] ?? '');
    $errors = [];
    if ($first === '' || $last === '') $errors[] = 'First and last name are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $phone)) $errors[] = 'Phone number format is invalid.';
    if ($spec === '') $errors[] = 'Subject specialty is required.';
    if ($password !== '' && strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $userId = null;
            if ($id) { $s = $pdo->prepare('SELECT user_id FROM teachers WHERE id = ?'); $s->execute([$id]); $userId = $s->fetchColumn() ?: null; }

            if ($username !== '') {
                if ($userId) {
                    $pdo->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$username, $userId]);
                    if ($password !== '') $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                } else {
                    if ($password === '') throw new RuntimeException('A password is required when creating a login account.');
                    $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?,?, 'teacher')")
                        ->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                    $userId = (int) $pdo->lastInsertId();
                }
            }
            if ($id) {
                $pdo->prepare('UPDATE teachers SET user_id=?, first_name=?, last_name=?, email=?, phone=?, specialty=? WHERE id=?')
                    ->execute([$userId, $first, $last, $email, $phone, $spec, $id]);
            } else {
                $pdo->prepare('INSERT INTO teachers (user_id, first_name, last_name, email, phone, specialty) VALUES (?,?,?,?,?,?)')
                    ->execute([$userId, $first, $last, $email, $phone, $spec]);
            }
            $pdo->commit();
            flash('success', $id ? 'Teacher updated.' : 'Teacher added.');
            redirect('index.php');
        } catch (RuntimeException $e) {
            $pdo->rollBack(); $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            $pdo->rollBack(); $errors[] = 'Email or username is already in use.';
        }
    }
    foreach ($errors as $er) flash('danger', $er);
}

$t = ['id' => 0, 'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'specialty' => '', 'username' => ''];
if (!empty($_GET['id'])) {
    $s = $pdo->prepare('SELECT t.*, u.username FROM teachers t LEFT JOIN users u ON u.id = t.user_id WHERE t.id = ?');
    $s->execute([(int) $_GET['id']]);
    $t = $s->fetch() ?: $t;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // keep entered values on error
    foreach (['first_name', 'last_name', 'email', 'phone', 'specialty', 'username'] as $k) $t[$k] = post($k);
    $t['id'] = (int) post('id');
}

$pageTitle = $t['id'] ? 'Edit Teacher' : 'Add Teacher'; $active = 'teachers';
require __DIR__ . '/../../includes/header.php';
?>
<h1 class="h3 page-title mb-3"><?= e($pageTitle) ?></h1>
<div class="card" style="max-width:720px"><div class="card-body">
<form method="post" class="needs-validation" novalidate>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
  <div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">First name</label><input class="form-control" name="first_name" value="<?= e($t['first_name']) ?>" maxlength="50" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Last name</label><input class="form-control" name="last_name" value="<?= e($t['last_name']) ?>" maxlength="50" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($t['email']) ?>" required></div>
    <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($t['phone']) ?>" maxlength="25"></div>
    <div class="col-12 mb-3"><label class="form-label">Subject specialty</label><input class="form-control" name="specialty" value="<?= e($t['specialty']) ?>" maxlength="100" required></div>
  </div>
  <hr><h2 class="h6">Login account <small class="text-muted">(optional — lets the teacher mark attendance &amp; enter grades)</small></h2>
  <div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">Username</label><input class="form-control" name="username" value="<?= e($t['username']) ?>" maxlength="50" autocomplete="off"></div>
    <div class="col-md-6 mb-3"><label class="form-label">Password <?= $t['id'] ? '<small class="text-muted">(leave blank to keep)</small>' : '' ?></label><input type="password" class="form-control" name="password" minlength="6" autocomplete="new-password"></div>
  </div>
  <button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="index.php">Cancel</a>
</form></div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
