<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM students WHERE id = ?'); $st->execute([$id]);
$s = $st->fetch();
if (!$s) { flash('danger', 'Student not found.'); redirect('index.php'); }
$classes = $pdo->query('SELECT id, class_name, section FROM classes ORDER BY class_name, section')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $first = post('first_name'); $last = post('last_name'); $dob = post('dob'); $cid = (int) post('class_id');
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    $s = array_merge($s, ['first_name' => $first, 'last_name' => $last, 'dob' => $dob, 'class_id' => $cid]);
    if ($first === '' || $last === '' || !$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d') || !$cid) {
        flash('danger', 'Please complete all fields with valid values.');
    } else {
        $pdo->prepare('UPDATE students SET first_name=?, last_name=?, dob=?, class_id=? WHERE id=?')->execute([$first, $last, $dob, $cid, $id]);
        flash('success', 'Student updated.');
        redirect('index.php');
    }
}
$title = 'Edit Student'; $pageTitle = $title; $active = 'students';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../includes/footer.php';
