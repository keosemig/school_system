<?php
require __DIR__ . '/config.php';
header('Content-Type: application/json');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

// Whitelist of tables and writable columns
const ENT = [
    'students'   => ['name', 'roll_no', 'class_id', 'gender', 'phone', 'email'],
    'teachers'   => ['name', 'subject', 'phone', 'email'],
    'classes'    => ['name', 'section', 'teacher_id'],
    'attendance' => ['student_id', 'date', 'status'],
    'grades'     => ['student_id', 'subject', 'exam', 'marks', 'max_marks'],
];

function out($data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') {
    out(['error' => 'Bad request'], 400);
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $_GET['action'] ?? '';
$e = $_GET['e'] ?? '';

try {
    if ($action === 'login') {
        $st = db()->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([trim($in['username'] ?? '')]);
        $u = $st->fetch();
        if (!$u || !password_verify($in['password'] ?? '', $u['password_hash'])) {
            out(['error' => 'Wrong username or password'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        out(['ok' => true, 'user' => $u['username']]);
    }
    if ($action === 'me') out(['auth' => isset($_SESSION['uid'])]);
    if ($action === 'logout') { session_destroy(); out(['ok' => true]); }

    if (!isset($_SESSION['uid'])) out(['error' => 'Please sign in'], 401);

    if ($action === 'password') {
        $new = $in['new'] ?? '';
        if (strlen($new) < 8) out(['error' => 'Use at least 8 characters'], 422);
        $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        if (!password_verify($in['old'] ?? '', $st->fetchColumn())) out(['error' => 'Current password is wrong'], 422);
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['uid']]);
        out(['ok' => true]);
    }

    if (!isset(ENT[$e])) out(['error' => 'Unknown resource'], 404);
    $cols = ENT[$e];

    if ($action === 'list') {
        out(db()->query("SELECT * FROM `$e` ORDER BY id DESC")->fetchAll());
    }
    if ($action === 'save') {
        $vals = [];
        foreach ($cols as $c) {
            $v = isset($in[$c]) ? trim((string)$in[$c]) : '';
            $vals[] = $v === '' ? null : $v;
        }
        if (!empty($in['id'])) {
            $set = implode(',', array_map(fn($c) => "`$c` = ?", $cols));
            db()->prepare("UPDATE `$e` SET $set WHERE id = ?")->execute([...$vals, (int)$in['id']]);
        } else {
            $names = implode(',', array_map(fn($c) => "`$c`", $cols));
            $ph = implode(',', array_fill(0, count($cols), '?'));
            db()->prepare("INSERT INTO `$e` ($names) VALUES ($ph)")->execute($vals);
        }
        out(['ok' => true]);
    }
    if ($action === 'delete') {
        db()->prepare("DELETE FROM `$e` WHERE id = ?")->execute([(int)($in['id'] ?? 0)]);
        out(['ok' => true]);
    }
    out(['error' => 'Unknown action'], 404);
} catch (PDOException $ex) {
    $msg = $ex->getCode() === '23000' ? 'That record already exists or is missing required data' : 'Database error';
    out(['error' => $msg], 400);
}
