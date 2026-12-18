<?php
// Soft delete: toggles a student between active and inactive. Records (attendance/grades) are preserved.
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_verify();
$id = (int) post('id');
$to = post('to') === 'active' ? 'active' : 'inactive';
$pdo = db();
if ($to === 'active') {
    $capCheck = $pdo->prepare("SELECT c.capacity, (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id AND st.status = 'active') AS enrolled
                               FROM students s JOIN classes c ON c.id = s.class_id WHERE s.id = ? AND s.status = 'inactive'");
    $capCheck->execute([$id]);
    $cap = $capCheck->fetch();
    if ($cap && (int) $cap['enrolled'] >= (int) $cap['capacity']) {
        flash('danger', 'Cannot reactivate student: their assigned class is already at full capacity.');
        redirect('index.php');
    }
}
$pdo->prepare('UPDATE students SET status = ? WHERE id = ?')->execute([$to, $id]);
flash('success', $to === 'active' ? 'Student reactivated.' : 'Student deactivated. Their records have been preserved.');
redirect('index.php');
