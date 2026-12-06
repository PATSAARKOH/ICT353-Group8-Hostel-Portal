<?php
/**
 * Admin Actions: Toggle Hostel Approval Status
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('public/dashboard_admin.php'));
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Security token mismatch. Please try again.');
    header('Location: ' . app_url('public/dashboard_admin.php'));
    exit;
}

$pdo = get_db_connection();
$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'toggle_approval') {
    $hostelId = filter_input(INPUT_POST, 'hostel_id', FILTER_VALIDATE_INT);
    if ($hostelId === false || $hostelId === null || $hostelId <= 0) {
        set_flash('error', 'Invalid hostel ID.');
        header('Location: ' . app_url('public/dashboard_admin.php'));
        exit;
    }

    $stmt = $pdo->prepare('SELECT hostel_id, name, is_approved FROM hostels WHERE hostel_id = ? LIMIT 1');
    $stmt->execute([$hostelId]);
    $hostel = $stmt->fetch();

    if (!$hostel) {
        set_flash('error', 'Hostel not found.');
        header('Location: ' . app_url('public/dashboard_admin.php'));
        exit;
    }

    $newState = ((int) $hostel['is_approved'] === 1) ? 0 : 1;
    $updateStmt = $pdo->prepare('UPDATE hostels SET is_approved = ? WHERE hostel_id = ?');
    $updateStmt->execute([$newState, $hostelId]);

    $label = $newState === 1 ? 'approved and published' : 'unpublished';
    set_flash('success', 'Hostel "' . $hostel['name'] . '" has been ' . $label . '.');
    header('Location: ' . app_url('public/dashboard_admin.php'));
    exit;
}

set_flash('error', 'Unsupported admin action.');
header('Location: ' . app_url('public/dashboard_admin.php'));
exit;
