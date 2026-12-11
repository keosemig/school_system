<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();
$classes = $pdo->query('SELECT id, class_name, section, capacity FROM classes ORDER BY class_name, section')->fetchAll();
$s = ['first_name' => '', 'last_name' => '', 'dob' => '', 'class_id' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $s = ['first_name' => post('first_name'), 'last_name' => post('last_name'), 'dob' => post('dob'), 'class_id' => (int) post('class_id')];
    $d = DateTime::createFromFormat('Y-m-d', $s['dob']);
    if ($s['first_name'] === '' || $s['last_name'] === '' || !$d || $d->format('Y-m-d') !== $s['dob'] || $s['dob'] > date('Y-m-d') || !$s['class_id']) {
        flash('danger', 'Please complete all fields with valid values.');
    } else {
        $year = date('Y');
        for ($try = 0; $try < 3; $try++) {          // retry on rare duplicate-code race
            $max = $pdo->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(student_code, '-', -1) AS UNSIGNED)) FROM students WHERE student_code LIKE ?");
            $max->execute(["STD-$year-%"]);
            $code = sprintf('STD-%s-%03d', $year, ((int) $max->fetchColumn()) + 1);
            try {
                $pdo->prepare("INSERT INTO students (student_code, first_name, last_name, class_id, dob, status) VALUES (?,?,?,?,?, 'active')")
                    ->execute([$code, $s['first_name'], $s['last_name'], $s['class_id'], $s['dob']]);
                flash('success', "Student registered with code $code.");
                redirect('index.php');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') throw $e;
            }
        }
        flash('danger', 'Could not generate a unique student code. Please try again.');
    }
}
$title = 'Register Student'; $pageTitle = $title; $active = 'students';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../includes/footer.php';
