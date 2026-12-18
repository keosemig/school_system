<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
$pdo = db();
$classes = $pdo->query("SELECT c.id, c.class_name, c.section, c.capacity,
                        (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status = 'active') AS enrolled
                        FROM classes c ORDER BY c.class_name, c.section")->fetchAll();
$s = ['first_name' => '', 'last_name' => '', 'dob' => '', 'gender' => '', 'class_id' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $s = [
        'first_name' => post('first_name'),
        'last_name'  => post('last_name'),
        'dob'        => post('dob'),
        'gender'     => post('gender'),
        'class_id'   => (int) post('class_id'),
    ];
    $d = DateTime::createFromFormat('Y-m-d', $s['dob']);
    $validGender = in_array($s['gender'], ['Female', 'Male', 'Other'], true);
    if ($s['first_name'] === '' || $s['last_name'] === '' || !$d || $d->format('Y-m-d') !== $s['dob'] || $s['dob'] > date('Y-m-d') || !$validGender || !$s['class_id']) {
        flash('danger', 'Please complete all fields with valid values.');
    } else {
        $capCheck = $pdo->prepare("SELECT c.capacity, (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.status = 'active') AS enrolled FROM classes c WHERE c.id = ?");
        $capCheck->execute([$s['class_id']]);
        $cap = $capCheck->fetch();
        if (!$cap) {
            flash('danger', 'Selected class does not exist.');
        } elseif ((int) $cap['enrolled'] >= (int) $cap['capacity']) {
            flash('danger', 'Selected class has reached its maximum capacity (' . (int) $cap['capacity'] . ').');
        } else {
            $year = date('Y');
            for ($try = 0; $try < 3; $try++) {          // retry on rare duplicate-code race
                $max = $pdo->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(student_code, '-', -1) AS UNSIGNED)) FROM students WHERE student_code LIKE ?");
                $max->execute(["STD-$year-%"]);
                $code = sprintf('STD-%s-%03d', $year, ((int) $max->fetchColumn()) + 1);
                try {
                    $pdo->prepare("INSERT INTO students (student_code, first_name, last_name, class_id, dob, gender, status) VALUES (?,?,?,?,?,?, 'active')")
                        ->execute([$code, $s['first_name'], $s['last_name'], $s['class_id'], $s['dob'], $s['gender']]);
                    flash('success', "Student registered with code $code.");
                    redirect('index.php');
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                }
            }
            flash('danger', 'Could not generate a unique student code. Please try again.');
        }
    }
}
$title = 'Register Student'; $pageTitle = $title; $active = 'students';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../includes/footer.php';
