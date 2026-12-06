<?php
/**
 * Hostel Manager Dashboard: Hostels, Rooms, Bookings & Maintenance Tickets
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_role('manager');

$pdo = get_db_connection();
$user = current_user();
$managerId = $user['user_id'];

// Owned Hostels
$hostelStmt = $pdo->prepare(
    'SELECT hostel_id, name, location, distance_km, gender_policy, is_approved
     FROM hostels
     WHERE manager_id = ?
     ORDER BY hostel_id DESC'
);
$hostelStmt->execute([$managerId]);
$hostels = $hostelStmt->fetchAll();

// Rooms in Owned Hostels
$roomStmt = $pdo->prepare(
    'SELECT
        r.room_id,
        r.room_number,
        r.room_type,
        r.price_per_semester,
        r.total_beds,
        r.available_beds,
        h.name AS hostel_name,
        h.is_approved
     FROM rooms r
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     WHERE h.manager_id = ?
     ORDER BY h.name ASC, r.room_number ASC'
);
$roomStmt->execute([$managerId]);
$rooms = $roomStmt->fetchAll();

// Bookings for Owned Hostels
$bookingStmt = $pdo->prepare(
    'SELECT
        b.booking_id,
        b.paystack_reference,
        b.amount_paid,
        b.status,
        b.booked_at,
        s.full_name AS student_name,
        s.student_id AS student_number,
        s.phone AS student_phone,
        r.room_number,
        h.name AS hostel_name
     FROM bookings b
     INNER JOIN rooms r ON b.room_id = r.room_id
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     INNER JOIN users s ON b.student_id = s.user_id
     WHERE h.manager_id = ?
     ORDER BY b.booked_at DESC'
);
$bookingStmt->execute([$managerId]);
$bookings = $bookingStmt->fetchAll();

// Maintenance Tickets for Owned Hostels
$ticketStmt = $pdo->prepare(
    "SELECT
        t.ticket_id,
        t.category,
        t.description,
        t.priority,
        t.status,
        t.created_at,
        s.full_name AS student_name,
        s.phone AS student_phone,
        r.room_number,
        h.name AS hostel_name
     FROM maintenance_tickets t
     INNER JOIN rooms r ON t.room_id = r.room_id
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     INNER JOIN users s ON t.student_id = s.user_id
     WHERE h.manager_id = ?
     ORDER BY FIELD(t.status, 'Open', 'In Progress', 'Resolved'), t.created_at DESC"
);
$ticketStmt->execute([$managerId]);
$tickets = $ticketStmt->fetchAll();

$totalBedsAvailable = array_sum(array_map(static fn(array $r): int => (int) $r['available_beds'], $rooms));
$confirmedBookings  = count(array_filter($bookings, static fn(array $b): bool => $b['status'] === 'Confirmed'));
$activeTickets      = count(array_filter($tickets, static fn(array $t): bool => $t['status'] !== 'Resolved'));

$pageTitle = 'HostelHub | Hostel Manager Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="container section-block">
    <div class="dashboard-header">
        <div>
            <h1>Hostel Manager Dashboard</h1>
            <p class="section-subtitle">Manage your hostels, room inventory, student bookings, and repair tickets.</p>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <span class="kpi-label">My Hostels</span>
            <strong class="kpi-value"><?= count($hostels) ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Available Beds</span>
            <strong class="kpi-value"><?= $totalBedsAvailable ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Confirmed Bookings</span>
            <strong class="kpi-value"><?= $confirmedBookings ?></strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Active Tickets</span>
            <strong class="kpi-value"><?= $activeTickets ?></strong>
        </div>
    </div>

    <div class="dashboard-split">
        <!-- Add New Hostel -->
        <div class="panel-card">
            <div class="panel-header">
                <h2>Register New Hostel</h2>
            </div>
            <form action="<?= e(app_url('actions/manager_action.php')) ?>" method="POST" class="stack-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_hostel">

                <div class="form-group">
                    <label for="hostelName">Hostel Name</label>
                    <input type="text" id="hostelName" name="name" required maxlength="150"
                           placeholder="e.g. Prempeh Heritage Hostel">
                </div>

                <div class="form-group">
                    <label for="hostelLocation">Location / Area</label>
                    <input type="text" id="hostelLocation" name="location" required maxlength="180"
                           placeholder="e.g. Tanoso-Kumasi Road">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="distanceKm">Distance to Campus (km)</label>
                        <input type="number" id="distanceKm" name="distance_km" required min="0.05" max="50" step="0.01"
                               placeholder="e.g. 0.75">
                    </div>

                    <div class="form-group">
                        <label for="genderPolicy">Gender Policy</label>
                        <select id="genderPolicy" name="gender_policy" required>
                            <option value="Mixed">Mixed</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>

                <p class="form-hint">Note: Newly added hostels require Admin approval before appearing on the public catalog.</p>
                <button type="submit" class="btn btn-primary btn-block">Add Hostel</button>
            </form>
        </div>

        <!-- Add Room to Owned Hostel -->
        <div class="panel-card">
            <div class="panel-header">
                <h2>Add Room to Hostel</h2>
            </div>
            <?php if (empty($hostels)): ?>
                <div class="empty-state-inline">Register a hostel first before adding rooms.</div>
            <?php else: ?>
                <form action="<?= e(app_url('actions/manager_action.php')) ?>" method="POST" class="stack-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_room">

                    <div class="form-group">
                        <label for="roomHostelId">Select Hostel</label>
                        <select id="roomHostelId" name="hostel_id" required>
                            <?php foreach ($hostels as $hostel): ?>
                                <option value="<?= (int) $hostel['hostel_id'] ?>">
                                    <?= e($hostel['name']) ?> (<?= $hostel['is_approved'] ? 'Approved' : 'Pending Approval' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="roomNumber">Room Number</label>
                            <input type="text" id="roomNumber" name="room_number" required maxlength="30"
                                   placeholder="e.g. C-104">
                        </div>

                        <div class="form-group">
                            <label for="roomType">Room Type</label>
                            <select id="roomType" name="room_type" required>
                                <option value="1-in-1">1-in-1</option>
                                <option value="2-in-1">2-in-1</option>
                                <option value="3-in-1">3-in-1</option>
                                <option value="4-in-1">4-in-1</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="pricePerSemester">Price / Semester (GHS)</label>
                            <input type="number" id="pricePerSemester" name="price_per_semester" required min="1" step="0.01"
                                   placeholder="e.g. 2400">
                        </div>

                        <div class="form-group">
                            <label for="totalBeds">Total Beds</label>
                            <input type="number" id="totalBeds" name="total_beds" required min="1" max="12"
                                   placeholder="e.g. 2">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-teal btn-block">Add Room</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Owned Hostels & Rooms -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>My Hostels &amp; Rooms</h2>
        </div>

        <?php if (empty($hostels)): ?>
            <div class="empty-state-inline">You have not added any hostels yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hostel</th>
                            <th>Location &amp; Distance</th>
                            <th>Gender Policy</th>
                            <th>Approval Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hostels as $hostel): ?>
                            <tr>
                                <td><strong><?= e($hostel['name']) ?></strong></td>
                                <td><?= e($hostel['location']) ?> (<?= number_format((float) $hostel['distance_km'], 2) ?> km)</td>
                                <td><?= e($hostel['gender_policy']) ?></td>
                                <td>
                                    <span class="badge <?= $hostel['is_approved'] ? 'badge-success' : 'badge-warning' ?>">
                                        <?= $hostel['is_approved'] ? 'Approved' : 'Pending Approval' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($rooms)): ?>
                <h3 class="subsection-title">Room Inventory (<?= count($rooms) ?>)</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Hostel</th>
                                <th>Room</th>
                                <th>Type</th>
                                <th>Semester Price</th>
                                <th>Beds Available</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td><?= e($room['hostel_name']) ?></td>
                                    <td><strong><?= e($room['room_number']) ?></strong></td>
                                    <td><?= e($room['room_type']) ?></td>
                                    <td>GHS <?= number_format((float) $room['price_per_semester'], 2) ?></td>
                                    <td>
                                        <span class="badge <?= (int) $room['available_beds'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                                            <?= (int) $room['available_beds'] ?> / <?= (int) $room['total_beds'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Student Bookings -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>Student Bookings</h2>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="empty-state-inline">No bookings recorded for your hostels yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Hostel &amp; Room</th>
                            <th>Reference</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>
                                    <strong><?= e($booking['student_name']) ?></strong><br>
                                    <small><?= e($booking['student_number'] ?: 'No ID') ?> &bull; <?= e($booking['student_phone']) ?></small>
                                </td>
                                <td><?= e($booking['hostel_name']) ?> &mdash; Room <?= e($booking['room_number']) ?></td>
                                <td><code><?= e($booking['paystack_reference']) ?></code></td>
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

    <!-- Maintenance Tickets -->
    <div class="panel-card">
        <div class="panel-header">
            <h2>Maintenance Requests</h2>
        </div>

        <?php if (empty($tickets)): ?>
            <div class="empty-state-inline">No maintenance tickets submitted for your hostels.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Student &amp; Room</th>
                            <th>Description</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Update Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                            <?php
                                $statusSlug = strtolower(str_replace(' ', '-', (string) $ticket['status']));
                                $prioritySlug = strtolower((string) $ticket['priority']);
                            ?>
                            <tr>
                                <td>
                                    <strong>#<?= (int) $ticket['ticket_id'] ?></strong><br>
                                    <small><?= e($ticket['category']) ?></small>
                                </td>
                                <td>
                                    <strong><?= e($ticket['student_name']) ?></strong><br>
                                    <small><?= e($ticket['hostel_name']) ?> &bull; Room <?= e($ticket['room_number']) ?></small>
                                </td>
                                <td class="wrap-cell"><?= e($ticket['description']) ?></td>
                                <td>
                                    <span class="badge badge-priority-<?= e($prioritySlug) ?>"><?= e($ticket['priority']) ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-ticket-<?= e($statusSlug) ?>"><?= e($ticket['status']) ?></span>
                                </td>
                                <td>
                                    <form action="<?= e(app_url('actions/manager_action.php')) ?>" method="POST" class="inline-status-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_ticket_status">
                                        <input type="hidden" name="ticket_id" value="<?= (int) $ticket['ticket_id'] ?>">
                                        <select name="status" aria-label="Ticket status">
                                            <option value="Open" <?= $ticket['status'] === 'Open' ? 'selected' : '' ?>>Open</option>
                                            <option value="In Progress" <?= $ticket['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                            <option value="Resolved" <?= $ticket['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-xs">Save</button>
                                    </form>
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
