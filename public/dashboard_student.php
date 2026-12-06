<?php
/**
 * Student Dashboard: Bookings, Receipts & Maintenance Ticketing
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_role('student');

$pdo = get_db_connection();
$user = current_user();
$studentId = $user['user_id'];

// Handle Student POST Actions (Maintenance Ticket Submission & Cancel Pending Booking)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token mismatch. Please try again.');
        header('Location: ' . app_url('public/dashboard_student.php'));
        exit;
    }

    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'submit_ticket') {
        $roomId      = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
        $category    = trim((string) ($_POST['category'] ?? ''));
        $priority    = trim((string) ($_POST['priority'] ?? 'Medium'));
        $description = trim((string) ($_POST['description'] ?? ''));

        $allowedCategories = ['Plumbing', 'Electrical', 'Carpentry', 'Other'];
        $allowedPriorities = ['Low', 'Medium', 'High'];

        if (
            $roomId === false || $roomId === null || $roomId <= 0
            || !in_array($category, $allowedCategories, true)
            || !in_array($priority, $allowedPriorities, true)
            || $description === ''
        ) {
            set_flash('error', 'Please complete all maintenance ticket fields.');
            header('Location: ' . app_url('public/dashboard_student.php'));
            exit;
        }

        // Verify student has a confirmed booking in this room
        $verifyRoomStmt = $pdo->prepare(
            "SELECT booking_id FROM bookings WHERE student_id = ? AND room_id = ? AND status = 'Confirmed' LIMIT 1"
        );
        $verifyRoomStmt->execute([$studentId, $roomId]);

        if (!$verifyRoomStmt->fetch()) {
            set_flash('error', 'You can only log maintenance tickets for rooms with a confirmed booking.');
            header('Location: ' . app_url('public/dashboard_student.php'));
            exit;
        }

        $ticketStmt = $pdo->prepare(
            "INSERT INTO maintenance_tickets (student_id, room_id, category, description, priority, status)
             VALUES (?, ?, ?, ?, ?, 'Open')"
        );
        $ticketStmt->execute([$studentId, $roomId, $category, $description, $priority]);

        set_flash('success', 'Maintenance ticket submitted! Your hostel manager has been notified.');
        header('Location: ' . app_url('public/dashboard_student.php'));
        exit;
    }

    if ($action === 'cancel_pending') {
        $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        if ($bookingId !== false && $bookingId !== null && $bookingId > 0) {
            $cancelStmt = $pdo->prepare(
                "UPDATE bookings SET status = 'Cancelled'
                 WHERE booking_id = ? AND student_id = ? AND status = 'Pending'"
            );
            $cancelStmt->execute([$bookingId, $studentId]);
            set_flash('info', 'Pending booking cancelled.');
        }
        header('Location: ' . app_url('public/dashboard_student.php'));
        exit;
    }
}

// Fetch Student's Bookings
$bookingStmt = $pdo->prepare(
    'SELECT
        b.booking_id,
        b.room_id,
        b.paystack_reference,
        b.amount_paid,
        b.status,
        b.booked_at,
        r.room_number,
        r.room_type,
        h.name AS hostel_name,
        h.location
     FROM bookings b
     INNER JOIN rooms r ON b.room_id = r.room_id
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     WHERE b.student_id = ?
     ORDER BY b.booked_at DESC'
);
$bookingStmt->execute([$studentId]);
$bookings = $bookingStmt->fetchAll();

// Confirmed rooms available for maintenance ticket dropdown
$confirmedRooms = [];
foreach ($bookings as $b) {
    if ($b['status'] === 'Confirmed') {
        $confirmedRooms[(int) $b['room_id']] = $b;
    }
}

// Fetch Student's Maintenance Tickets
$ticketStmt = $pdo->prepare(
    'SELECT
        t.ticket_id,
        t.category,
        t.description,
        t.priority,
        t.status,
        t.created_at,
        r.room_number,
        h.name AS hostel_name
     FROM maintenance_tickets t
     INNER JOIN rooms r ON t.room_id = r.room_id
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     WHERE t.student_id = ?
     ORDER BY t.created_at DESC'
);
$ticketStmt->execute([$studentId]);
$tickets = $ticketStmt->fetchAll();

$confirmedCount = count(array_filter($bookings, static fn(array $b): bool => $b['status'] === 'Confirmed'));
$pendingCount   = count(array_filter($bookings, static fn(array $b): bool => $b['status'] === 'Pending'));
$openTickets    = count(array_filter($tickets, static fn(array $t): bool => $t['status'] !== 'Resolved'));
$resolvedCount  = count(array_filter($tickets, static fn(array $t): bool => $t['status'] === 'Resolved'));

$pageTitle = 'HostelHub | Student Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container section-block">
    <div class="dashboard-header">
        <div>
            <h1>Student Dashboard</h1>
            <p class="section-subtitle">
                Welcome, <?= e($user['full_name']) ?>
                <?php if (!empty($user['student_id'])): ?>
                    (ID: <code><?= e($user['student_id']) ?></code>)
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= e(app_url('public/index.php')) ?>" class="btn btn-teal">Browse More Rooms</a>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-label">Confirmed Bookings</span>
            <strong class="kpi-value"><?= $confirmedCount ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Pending Payments</span>
            <strong class="kpi-value"><?= $pendingCount ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Active Tickets</span>
            <strong class="kpi-value"><?= $openTickets ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Resolved Tickets</span>
            <strong class="kpi-value"><?= $resolvedCount ?></strong>
        </div>
    </div>

    <!-- Bookings Section -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>My Room Bookings</h2>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="empty-state-inline">
                You have not booked any hostel room yet. <a href="<?= e(app_url('public/index.php')) ?>">Explore available rooms</a>.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hostel &amp; Room</th>
                            <th>Reference</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Booked On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>
                                    <strong><?= e($booking['hostel_name']) ?></strong><br>
                                    <small>Room <?= e($booking['room_number']) ?> (<?= e($booking['room_type']) ?>)</small>
                                </td>
                                <td><code><?= e($booking['paystack_reference']) ?></code></td>
                                <td>GHS <?= number_format((float) $booking['amount_paid'], 2) ?></td>
                                <td>
                                    <span class="badge badge-status-<?= e(strtolower($booking['status'])) ?>">
                                        <?= e($booking['status']) ?>
                                    </span>
                                </td>
                                <td><?= e(date('d M Y, H:i', strtotime((string) $booking['booked_at']))) ?></td>
                                <td class="table-actions">
                                    <?php if ($booking['status'] === 'Confirmed'): ?>
                                        <a href="<?= e(app_url('public/receipt.php?ref=' . urlencode($booking['paystack_reference']))) ?>"
                                           class="btn btn-teal btn-xs">
                                            View Receipt
                                        </a>
                                    <?php elseif ($booking['status'] === 'Pending'): ?>
                                        <?php if (is_paystack_configured()): ?>
                                            <a href="<?= e(app_url('actions/verify_payment.php?reference=' . urlencode($booking['paystack_reference']))) ?>"
                                               class="btn btn-primary btn-xs">
                                                Verify Payment
                                            </a>
                                        <?php else: ?>
                                            <form action="<?= e(app_url('actions/verify_payment.php')) ?>" method="POST" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="reference" value="<?= e($booking['paystack_reference']) ?>">
                                                <input type="hidden" name="simulate" value="1">
                                                <button type="submit" class="btn btn-teal btn-xs">Simulate Pay</button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?= e(app_url('public/dashboard_student.php')) ?>" method="POST" class="inline-form confirm-action-form"
                                              data-confirm="Cancel this pending booking?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="cancel_pending">
                                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Cancel</button>
                                        </form>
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

    <div class="dashboard-split">
        <!-- Submit Maintenance Ticket -->
        <div class="panel-card">
            <div class="panel-header">
                <h2>Report a Maintenance Issue</h2>
            </div>

            <?php if (empty($confirmedRooms)): ?>
                <div class="empty-state-inline">
                    Once you have a <strong>Confirmed</strong> room booking, you can submit maintenance requests for your room here.
                </div>
            <?php else: ?>
                <form action="<?= e(app_url('public/dashboard_student.php')) ?>" method="POST" class="stack-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_ticket">

                    <div class="form-group">
                        <label for="ticketRoomId">Booked Room</label>
                        <select id="ticketRoomId" name="room_id" required>
                            <?php foreach ($confirmedRooms as $cRoom): ?>
                                <option value="<?= (int) $cRoom['room_id'] ?>">
                                    <?= e($cRoom['hostel_name']) ?> &mdash; Room <?= e($cRoom['room_number']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="ticketCategory">Fault Category</label>
                            <select id="ticketCategory" name="category" required>
                                <option value="Plumbing">Plumbing</option>
                                <option value="Electrical">Electrical</option>
                                <option value="Carpentry">Carpentry</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="ticketPriority">Priority</label>
                            <select id="ticketPriority" name="priority" required>
                                <option value="Low">Low</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="High">High</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ticketDescription">Fault Description</label>
                        <textarea id="ticketDescription" name="description" rows="4" required
                                  placeholder="Describe the repair needed (e.g. leaking washroom tap, faulty socket)..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Submit Maintenance Ticket</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Maintenance Ticket History -->
        <div class="panel-card">
            <div class="panel-header">
                <h2>My Maintenance Tickets</h2>
            </div>

            <?php if (empty($tickets)): ?>
                <div class="empty-state-inline">No maintenance tickets logged yet.</div>
            <?php else: ?>
                <div class="ticket-list">
                    <?php foreach ($tickets as $ticket): ?>
                        <?php
                            $statusSlug = strtolower(str_replace(' ', '-', (string) $ticket['status']));
                            $prioritySlug = strtolower((string) $ticket['priority']);
                        ?>
                        <article class="ticket-item">
                            <div class="ticket-top">
                                <div>
                                    <strong>#<?= (int) $ticket['ticket_id'] ?> &bull; <?= e($ticket['category']) ?></strong>
                                    <div class="ticket-meta">
                                        <?= e($ticket['hostel_name']) ?> &bull; Room <?= e($ticket['room_number']) ?>
                                    </div>
                                </div>
                                <div class="ticket-badges">
                                    <span class="badge badge-priority-<?= e($prioritySlug) ?>"><?= e($ticket['priority']) ?></span>
                                    <span class="badge badge-ticket-<?= e($statusSlug) ?>"><?= e($ticket['status']) ?></span>
                                </div>
                            </div>
                            <p class="ticket-desc"><?= e($ticket['description']) ?></p>
                            <div class="ticket-date">Logged <?= e(date('d M Y, H:i', strtotime((string) $ticket['created_at']))) ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
