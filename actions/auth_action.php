<?php
/**
 * Authentication Handler (Login & Registration)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('public/login.php'));
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Security token mismatch. Please try again.');
    header('Location: ' . app_url('public/login.php'));
    exit;
}

$action = trim((string) ($_POST['action'] ?? ''));
$pdo = get_db_connection();

if ($action === 'register') {
    $fullName        = trim((string) ($_POST['full_name'] ?? ''));
    $email           = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone           = trim((string) ($_POST['phone'] ?? ''));
    $role            = trim((string) ($_POST['role'] ?? 'student'));
    $studentId       = trim((string) ($_POST['student_id'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($fullName === '' || $email === '' || $phone === '' || $password === '') {
        set_flash('error', 'Please fill in all required registration fields.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Please enter a valid email address.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    if (!in_array($role, ['student', 'manager'], true)) {
        set_flash('error', 'Invalid account role selected.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    if ($role === 'student' && $studentId === '') {
        set_flash('error', 'Student ID is required for student accounts.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    if (strlen($password) < 8) {
        set_flash('error', 'Password must be at least 8 characters long.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    if ($password !== $confirmPassword) {
        set_flash('error', 'Passwords do not match.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    $studentIdValue = ($role === 'student') ? $studentId : null;

    // Check duplicate email or student_id
    $checkStmt = $pdo->prepare(
        'SELECT user_id FROM users WHERE email = ? OR (? IS NOT NULL AND student_id = ?) LIMIT 1'
    );
    $checkStmt->execute([$email, $studentIdValue, $studentIdValue]);
    if ($checkStmt->fetch()) {
        set_flash('error', 'An account with that email or Student ID already exists.');
        header('Location: ' . app_url('public/register.php'));
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $insertStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, phone, student_id, password_hash, role)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertStmt->execute([$fullName, $email, $phone, $studentIdValue, $passwordHash, $role]);

    $newUserId = (int) $pdo->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['user_id']    = $newUserId;
    $_SESSION['full_name']  = $fullName;
    $_SESSION['email']      = $email;
    $_SESSION['role']       = $role;
    $_SESSION['student_id'] = $studentIdValue;

    set_flash('success', 'Welcome to HostelHub, ' . $fullName . '! Your account has been created.');
    header('Location: ' . app_url(dashboard_path_for_role($role)));
    exit;
}

if ($action === 'login') {
    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        set_flash('error', 'Please enter both email and password.');
        header('Location: ' . app_url('public/login.php'));
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, email, student_id, password_hash, role
         FROM users
         WHERE email = ?
         LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        set_flash('error', 'Invalid email address or password.');
        header('Location: ' . app_url('public/login.php'));
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['user_id'];
    $_SESSION['full_name']  = (string) $user['full_name'];
    $_SESSION['email']      = (string) $user['email'];
    $_SESSION['role']       = (string) $user['role'];
    $_SESSION['student_id'] = $user['student_id'];

    set_flash('success', 'Signed in successfully as ' . $user['full_name'] . '.');
    header('Location: ' . app_url(dashboard_path_for_role((string) $user['role'])));
    exit;
}

set_flash('error', 'Unsupported authentication action.');
header('Location: ' . app_url('public/login.php'));
exit;
