<?php
/**
 * Printable Booking Receipt Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_login();

$pdo = get_db_connection();
$user = current_user();
$ref = trim((string) ($_GET['ref'] ?? ''));

if ($ref === '') {
    set_flash('error', 'No booking reference provided.');
    header('Location: ' . app_url(dashboard_path_for_role($user['role'])));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT
        b.booking_id,
        b.student_id,
        b.paystack_reference,
        b.amount_paid,
        b.status,
        b.booked_at,
        s.full_name AS student_name,
        s.email AS student_email,
        s.phone AS student_phone,
        s.student_id AS student_number,
        r.room_number,
        r.room_type,
        h.hostel_id,
        h.manager_id,
        h.name AS hostel_name,
        h.location AS hostel_location,
        h.gender_policy,
        m.full_name AS manager_name,
        m.phone AS manager_phone
     FROM bookings b
     INNER JOIN users s ON b.student_id = s.user_id
     INNER JOIN rooms r ON b.room_id = r.room_id
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     INNER JOIN users m ON h.manager_id = m.user_id
     WHERE b.paystack_reference = ?
     LIMIT 1'
);
$stmt->execute([$ref]);
$receipt = $stmt->fetch();

if (!$receipt) {
    set_flash('error', 'Receipt not found for reference: ' . $ref);
    header('Location: ' . app_url(dashboard_path_for_role($user['role'])));
    exit;
}

$isOwnerStudent = $user['role'] === 'student' && (int) $receipt['student_id'] === $user['user_id'];
$isOwnerManager = $user['role'] === 'manager' && (int) $receipt['manager_id'] === $user['user_id'];
$isAdmin        = $user['role'] === 'admin';

if (!$isOwnerStudent && !$isOwnerManager && !$isAdmin) {
    set_flash('error', 'Access denied: you cannot view another student\'s receipt.');
    header('Location: ' . app_url(dashboard_path_for_role($user['role'])));
    exit;
}

$pageTitle = 'HostelHub | Booking Receipt ' . $receipt['paystack_reference'];
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container section-block receipt-page">
    <div class="receipt-toolbar no-print">
        <a href="<?= e(app_url(dashboard_path_for_role($user['role']))) ?>" class="btn btn-secondary">
            &larr; Back to Dashboard
        </a>
        <button type="button" id="printReceiptBtn" class="btn btn-teal">
            Print / Save Receipt
        </button>
    </div>

    <div class="receipt-card">
        <div class="receipt-header">
            <div>
                <span class="receipt-brand">HostelHub Campus Portal</span>
                <h1>Official Accommodation Booking Receipt</h1>
                <p>ICT353 Group Eight &bull; Verified Hostel Reservation</p>
            </div>
            <div class="receipt-status-box">
                <span class="badge badge-status-<?= e(strtolower($receipt['status'])) ?>">
                    <?= e($receipt['status']) ?>
                </span>
                <div class="receipt-id">Receipt #<?= (int) $receipt['booking_id'] ?></div>
            </div>
        </div>

        <div class="receipt-grid">
            <div class="receipt-section">
                <h3>Student Details</h3>
                <dl class="receipt-dl">
                    <dt>Full Name</dt>
                    <dd><?= e($receipt['student_name']) ?></dd>
                    <dt>Student ID</dt>
                    <dd><?= e($receipt['student_number'] ?: 'N/A') ?></dd>
                    <dt>Email</dt>
                    <dd><?= e($receipt['student_email']) ?></dd>
                    <dt>Phone</dt>
                    <dd><?= e($receipt['student_phone']) ?></dd>
                </dl>
            </div>

            <div class="receipt-section">
                <h3>Accommodation Details</h3>
                <dl class="receipt-dl">
                    <dt>Hostel Name</dt>
                    <dd><?= e($receipt['hostel_name']) ?></dd>
                    <dt>Location</dt>
                    <dd><?= e($receipt['hostel_location']) ?></dd>
                    <dt>Room &amp; Capacity</dt>
                    <dd>Room <?= e($receipt['room_number']) ?> (<?= e($receipt['room_type']) ?> &bull; <?= e($receipt['gender_policy']) ?>)</dd>
                    <dt>Hostel Manager</dt>
                    <dd><?= e($receipt['manager_name']) ?> (<?= e($receipt['manager_phone']) ?>)</dd>
                </dl>
            </div>
        </div>

        <div class="receipt-payment-summary">
            <div>
                <span class="label">Paystack Reference</span>
                <strong><code><?= e($receipt['paystack_reference']) ?></code></strong>
            </div>
            <div>
                <span class="label">Booking Date</span>
                <strong><?= e(date('d M Y, h:i A', strtotime((string) $receipt['booked_at']))) ?></strong>
            </div>
            <div>
                <span class="label">Amount Paid (Semester)</span>
                <strong class="receipt-amount">GHS <?= number_format((float) $receipt['amount_paid'], 2) ?></strong>
            </div>
        </div>

        <div class="receipt-footer-note">
            Present this digital or printed receipt to your Hostel Manager upon key collection and check-in.
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
