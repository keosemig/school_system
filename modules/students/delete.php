<?php
// Soft delete: toggles a student between active and inactive. Records (attendance/grades) are preserved.
require_once __DIR__ . '/../../includes/auth_check.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_verify();
$to = post('to') === 'active' ? 'active' : 'inactive';
db()->prepare('UPDATE students SET status = ? WHERE id = ?')->execute([$to, (int) post('id')]);
flash('success', $to === 'active' ? 'Student reactivated.' : 'Student deactivated. Their records have been preserved.');
redirect('index.php');
