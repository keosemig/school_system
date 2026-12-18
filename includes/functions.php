<?php
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function redirect(string $url): void { header('Location: ' . $url); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

function is_admin(): bool { return ($_SESSION['role'] ?? '') === 'admin'; }
function require_admin(): void {
    if (!is_admin()) {
        flash('danger', 'Administrator access is required for that page.');
        redirect(BASE_URL . '/dashboard.php');
    }
}

const ACADEMIC_TERMS = ['Term 1', 'Term 2', 'Final Term'];

/** Grading scale: returns [letter, passed?, remark] for a percentage (pass mark 60%). */
function grade_for(float $pct): array {
    if ($pct >= 90) return ['A', true, 'Excellent'];
    if ($pct >= 80) return ['B', true, 'Good'];
    if ($pct >= 70) return ['C', true, 'Satisfactory'];
    if ($pct >= 60) return ['D', true, 'Needs Support'];
    return ['F', false, 'Academic Warning'];
}

function post(string $k, string $default = ''): string { return trim((string) ($_POST[$k] ?? $default)); }
