<?php
/**
 * User Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

if (is_logged_in()) {
    header('Location: ' . app_url(dashboard_path_for_role((string) $_SESSION['role'])));
    exit;
}

$pageTitle = 'HostelHub | Create Account';
$activeNav = 'register';

require_once __DIR__ . '/includes/header.php';
?>

<section class="container auth-wrapper">
    <div class="auth-card auth-card-wide">
        <div class="auth-header">
            <h1>Create Your HostelHub Account</h1>
            <p>Register as a campus student to book rooms or as a hostel manager to list properties.</p>
        </div>

        <form action="<?= e(app_url('actions/auth_action.php')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="register">

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required maxlength="120"
                           placeholder="e.g. Kwabena Nkrumah">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required maxlength="150"
                           placeholder="e.g. kwabena@st.aamusted.edu.gh">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" required maxlength="25"
                           placeholder="e.g. 0241234567">
                </div>

                <div class="form-group">
                    <label for="role">Account Role</label>
                    <select id="role" name="role" required>
                        <option value="student">Student (Book Rooms &amp; Log Tickets)</option>
                        <option value="manager">Hostel Manager (List Hostels &amp; Rooms)</option>
                    </select>
                </div>
            </div>

            <div class="form-group" id="studentIdGroup">
                <label for="student_id">Student ID Number</label>
                <input type="text" id="student_id" name="student_id" maxlength="30"
                       placeholder="e.g. 5240100441 (Required for students)">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="password">Password (min 8 characters)</label>
                    <input type="password" id="password" name="password" required minlength="8"
                           autocomplete="new-password" placeholder="Create a strong password">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8"
                           autocomplete="new-password" placeholder="Repeat password">
                </div>
            </div>

            <button type="submit" class="btn btn-teal btn-block">Create Account</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="<?= e(app_url('public/login.php')) ?>">Sign in here</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
