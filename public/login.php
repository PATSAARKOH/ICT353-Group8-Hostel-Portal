<?php
/**
 * User Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

if (is_logged_in()) {
    header('Location: ' . app_url(dashboard_path_for_role((string) $_SESSION['role'])));
    exit;
}

$pageTitle = 'HostelHub | Sign In';
$activeNav = 'login';

require_once __DIR__ . '/includes/header.php';
?>

<section class="container auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Welcome Back</h1>
            <p>Sign in to manage bookings, rooms, or maintenance tickets.</p>
        </div>

        <form action="<?= e(app_url('actions/auth_action.php')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required autocomplete="email"
                       placeholder="e.g. kofi.boateng@st.aamusted.edu.gh">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password"
                       placeholder="Enter your password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <div class="auth-footer">
            New to HostelHub? <a href="<?= e(app_url('public/register.php')) ?>">Create an account</a>
        </div>

        <div class="demo-credentials">
            <h4>Demo Seed Accounts (Password: <code>Password123</code>)</h4>
            <ul>
                <li><strong>Student:</strong> <code>kofi.boateng@st.aamusted.edu.gh</code></li>
                <li><strong>Manager:</strong> <code>kwame.mensah@hostelhub.edu.gh</code></li>
                <li><strong>Admin:</strong> <code>admin@hostelhub.edu.gh</code></li>
            </ul>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
