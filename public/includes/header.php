<?php
/**
 * Shared Page Header & Navigation Bar
 * Expects $pageTitle (string) and optional $activeNav (string).
 */

declare(strict_types=1);

$user = current_user();
$flash = get_flash();
$pageTitle = $pageTitle ?? 'HostelHub | Campus Hostel Room Booking & Maintenance Portal';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('public/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= e(app_url('public/index.php')) ?>" class="brand">
            <span class="brand-mark" aria-hidden="true">HH</span>
            <span class="brand-text">
                <strong>HostelHub</strong>
                <small>Campus Accommodation Portal</small>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav" aria-label="Primary navigation">
            <a href="<?= e(app_url('public/index.php')) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">
                Browse Rooms
            </a>

            <?php if ($user !== null): ?>
                <a href="<?= e(app_url(dashboard_path_for_role($user['role']))) ?>"
                   class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                    Dashboard
                </a>
                <span class="nav-user-pill">
                    <?= e($user['full_name']) ?>
                    <span class="role-tag"><?= e(ucfirst($user['role'])) ?></span>
                </span>
                <a href="<?= e(app_url('actions/logout.php')) ?>" class="btn btn-outline-light btn-sm">
                    Logout
                </a>
            <?php else: ?>
                <a href="<?= e(app_url('public/login.php')) ?>" class="nav-link <?= $activeNav === 'login' ? 'active' : '' ?>">
                    Login
                </a>
                <a href="<?= e(app_url('public/register.php')) ?>" class="btn btn-teal btn-sm <?= $activeNav === 'register' ? 'active' : '' ?>">
                    Register
                </a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="main-content">
    <?php if ($flash !== null): ?>
        <div class="container flash-container">
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Dismiss alert">&times;</button>
            </div>
        </div>
    <?php endif; ?>
