<?php
// Expects: $pageTitle (string), $active (string nav key)
$pageTitle = $pageTitle ?? 'School Management System';
$active    = $active ?? '';
$nav = [
    ['dashboard', '/dashboard.php',                 'bi-speedometer2',    'Dashboard', false],
    ['classes',   '/modules/classes/index.php',     'bi-diagram-3',       'Classes & Subjects', true],
    ['teachers',  '/modules/teachers/index.php',    'bi-person-workspace','Teachers', true],
    ['students',  '/modules/students/index.php',    'bi-people',          'Students', true],
    ['attendance','/modules/attendance/mark.php',   'bi-calendar-check',  'Mark Attendance', false],
    ['att_report','/modules/attendance/report.php', 'bi-bar-chart-line',  'Attendance Report', false],
    ['grades',    '/modules/grades/enter.php',      'bi-pencil-square',   'Enter Grades', false],
    ['report',    '/modules/grades/report_card.php','bi-file-earmark-text','Report Cards', false],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | School Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<header class="topbar d-md-none d-print-none">
  <button class="btn btn-sm btn-outline-light" data-bs-toggle="collapse" data-bs-target="#sidebar" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
  <span class="ms-2 fw-semibold">School SMS</span>
</header>
<div class="layout">
  <nav id="sidebar" class="sidebar collapse d-md-flex flex-column d-print-none">
    <div class="brand"><i class="bi bi-mortarboard-fill"></i> School SMS</div>
    <ul class="nav flex-column flex-grow-1">
      <?php foreach ($nav as [$key, $href, $icon, $label, $adminOnly]):
          if ($adminOnly && !is_admin()) continue; ?>
        <li class="nav-item">
          <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= BASE_URL . $href ?>">
            <i class="bi <?= $icon ?>"></i> <?= e($label) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="user-box">
      <div class="small text-white-50">Signed in as</div>
      <div class="fw-semibold"><?= e($_SESSION['username'] ?? '') ?> <span class="badge bg-light text-dark"><?= e($_SESSION['role'] ?? '') ?></span></div>
      <a class="btn btn-sm btn-outline-light w-100 mt-2" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
  </nav>
  <main class="content">
    <?php foreach ($_SESSION['flash'] ?? [] as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show d-print-none" role="alert">
        <?= e($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endforeach; unset($_SESSION['flash']); ?>
