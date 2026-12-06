<?php
/**
 * System Admin Dashboard: Hostel Approval & Platform Overview
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_role('admin');

$pdo = get_db_connection();
$user = current_user();

// Fetch all hostels with manager info and room counts
$hostelsStmt = $pdo->query(
    'SELECT
        h.hostel_id,
        h.name,
        h.location,
        h.distance_km,
        h.gender_policy,
        h.is_approved,
        u.full_name AS manager_name,
        u.email AS manager_email,
        u.phone AS manager_phone,
        COUNT(r.room_id) AS room_count,
        COALESCE(SUM(r.available_beds), 0) AS total_available_beds
     FROM hostels h
     INNER JOIN users u ON h.manager_id = u.user_id
     LEFT JOIN rooms r ON h.hostel_id = r.hostel_id
     GROUP BY h.hostel_id, h.name, h.location, h.distance_km, h.gender_policy, h.is_approved,
              u.full_name, u.email, u.phone
     ORDER BY h.is_approved ASC, h.hostel_id DESC'
);
$hostels = $hostelsStmt->fetchAll();

// Platform Metrics
$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$confirmedStats = $pdo->query(
    "SELECT COUNT(*) AS cnt, COALESCE(SUM(amount_paid), 0) AS total_revenue
     FROM bookings WHERE status = 'Confirmed'"
)->fetch();

$approvedCount = count(array_filter($hostels, static fn(array $h): bool => (bool) $h['is_approved']));
$pendingCount  = count($hostels) - $approvedCount;

// Recent Bookings across platform
$recentBookings = $pdo->query(
    'SELECT
        b.paystack_reference,
        b.amount_paid,
        b.status,
        b.booked_at,
        s.full_name AS student_name,
        r.room_number,
        h.name AS hostel_name
     FROM bookings b
     INNER JOIN users s ON b.student_id = s.user_id
     INNER JOIN rooms r ON b.room_id = r.room_id
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     ORDER BY b.booked_at DESC
     LIMIT 10'
)->fetchAll();

$pageTitle = 'HostelHub | Admin Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container section-block">
    <div class="dashboard-header">
        <div>
            <h1>Admin Control Panel</h1>
            <p class="section-subtitle">Approve or unpublish campus hostels and monitor platform activity.</p>
        </div>
        <a href="<?= e(app_url('public/index.php')) ?>" class="btn btn-secondary">View Public Portal</a>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-label">Approved Hostels</span>
            <strong class="kpi-value"><?= $approvedCount ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Pending Approval</span>
            <strong class="kpi-value"><?= $pendingCount ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Registered Users</span>
            <strong class="kpi-value"><?= $totalUsers ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Confirmed Revenue</span>
            <strong class="kpi-value">GHS <?= number_format((float) $confirmedStats['total_revenue'], 2) ?></strong>
        </div>
    </div>

    <!-- Hostel Approval Management -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>All Registered Hostels (<?= count($hostels) ?>)</h2>
        </div>

        <?php if (empty($hostels)): ?>
            <div class="empty-state-inline">No hostels have been registered yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hostel</th>
                            <th>Manager</th>
                            <th>Policy &amp; Distance</th>
                            <th>Rooms / Beds</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hostels as $hostel): ?>
                            <?php $isApproved = (bool) $hostel['is_approved']; ?>
                            <tr>
                                <td>
                                    <strong><?= e($hostel['name']) ?></strong><br>
                                    <small><?= e($hostel['location']) ?></small>
                                </td>
                                <td>
                                    <?= e($hostel['manager_name']) ?><br>
                                    <small><?= e($hostel['manager_email']) ?> &bull; <?= e($hostel['manager_phone']) ?></small>
                                </td>
                                <td>
                                    <?= e($hostel['gender_policy']) ?> &bull; <?= number_format((float) $hostel['distance_km'], 2) ?> km
                                </td>
                                <td>
                                    <?= (int) $hostel['room_count'] ?> rooms (<?= (int) $hostel['total_available_beds'] ?> beds free)
                                </td>
                                <td>
                                    <span class="badge <?= $isApproved ? 'badge-success' : 'badge-warning' ?>">
                                        <?= $isApproved ? 'Published' : 'Unpublished' ?>
                                    </span>
                                </td>
                                <td>
                                    <form action="<?= e(app_url('actions/admin_action.php')) ?>" method="POST"
                                          class="confirm-action-form"
                                          data-confirm="<?= $isApproved ? 'Unpublish' : 'Approve & publish' ?> <?= e($hostel['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_approval">
                                        <input type="hidden" name="hostel_id" value="<?= (int) $hostel['hostel_id'] ?>">
                                        <button type="submit"
                                                class="btn <?= $isApproved ? 'btn-danger' : 'btn-teal' ?> btn-xs">
                                            <?= $isApproved ? 'Unpublish' : 'Approve & Publish' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Bookings Overview -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>Recent Platform Bookings</h2>
        </div>

        <?php if (empty($recentBookings)): ?>
            <div class="empty-state-inline">No bookings recorded yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Student</th>
                            <th>Hostel &amp; Room</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBookings as $booking): ?>
                            <tr>
                                <td><code><?= e($booking['paystack_reference']) ?></code></td>
                                <td><?= e($booking['student_name']) ?></td>
                                <td><?= e($booking['hostel_name']) ?> &mdash; Room <?= e($booking['room_number']) ?></td>
                                <td>GHS <?= number_format((float) $booking['amount_paid'], 2) ?></td>
                                <td>
                                    <span class="badge badge-status-<?= e(strtolower($booking['status'])) ?>">
                                        <?= e($booking['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($booking['status'] === 'Confirmed'): ?>
                                        <a href="<?= e(app_url('public/receipt.php?ref=' . urlencode($booking['paystack_reference']))) ?>"
                                           class="btn btn-teal btn-xs">Receipt</a>
                                    <?php else: ?>
                                        <span class="muted-text">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
