<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM students WHERE id = ?'); $st->execute([$id]);
$s = $st->fetch();
if (!$s) { flash('danger', 'Student not found.'); redirect('index.php'); }
$classes = $pdo->query("SELECT c.id, c.class_name, c.section, c.capacity,
                        (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.status = 'active') AS enrolled
                        FROM classes c ORDER BY c.class_name, c.section")->fetchAll();
$origClassId = (int) $s['class_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $first = post('first_name'); $last = post('last_name'); $dob = post('dob'); $gender = post('gender'); $cid = (int) post('class_id');
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    $validGender = in_array($gender, ['Female', 'Male', 'Other'], true);
    $s = array_merge($s, ['first_name' => $first, 'last_name' => $last, 'dob' => $dob, 'gender' => $gender, 'class_id' => $cid]);
    if ($first === '' || $last === '' || !$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d') || !$validGender || !$cid) {
        flash('danger', 'Please complete all fields with valid values.');
    } else {
        $canMove = true;
        if ($cid !== $origClassId && $s['status'] === 'active') {
            $capCheck = $pdo->prepare("SELECT c.capacity, (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.status = 'active') AS enrolled FROM classes c WHERE c.id = ?");
            $capCheck->execute([$cid]);
            $cap = $capCheck->fetch();
            if (!$cap) {
                flash('danger', 'Selected class does not exist.');
                $canMove = false;
            } elseif ((int) $cap['enrolled'] >= (int) $cap['capacity']) {
                flash('danger', 'Selected class has reached its maximum capacity (' . (int) $cap['capacity'] . ').');
                $canMove = false;
            }
        }
        if ($canMove) {
            $pdo->prepare('UPDATE students SET first_name=?, last_name=?, dob=?, gender=?, class_id=? WHERE id=?')
                ->execute([$first, $last, $dob, $gender, $cid, $id]);
            flash('success', 'Student updated.');
            redirect('index.php');
        }
    }
}
$title = 'Edit Student'; $pageTitle = $title; $active = 'students';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../includes/footer.php';
