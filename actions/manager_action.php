<?php
/**
 * Hostel Manager Actions: Add Hostel, Add Room, Update Maintenance Ticket
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_role('manager');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('public/dashboard_manager.php'));
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Security token mismatch. Please try again.');
    header('Location: ' . app_url('public/dashboard_manager.php'));
    exit;
}

$pdo = get_db_connection();
$managerId = current_user()['user_id'];
$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'add_hostel') {
    $name         = trim((string) ($_POST['name'] ?? ''));
    $location     = trim((string) ($_POST['location'] ?? ''));
    $distanceKm   = filter_input(INPUT_POST, 'distance_km', FILTER_VALIDATE_FLOAT);
    $genderPolicy = trim((string) ($_POST['gender_policy'] ?? ''));

    if (
        $name === ''
        || $location === ''
        || $distanceKm === false
        || $distanceKm <= 0
        || $distanceKm > 99.99
        || !in_array($genderPolicy, ['Male', 'Female', 'Mixed'], true)
    ) {
        set_flash('error', 'Please provide valid hostel details (distance between 0.01 and 99.99 km).');
        header('Location: ' . app_url('public/dashboard_manager.php'));
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO hostels (manager_id, name, location, distance_km, gender_policy, is_approved)
         VALUES (?, ?, ?, ?, ?, 0)'
    );
    $stmt->execute([$managerId, $name, $location, round($distanceKm, 2), $genderPolicy]);

    set_flash('success', 'Hostel "' . $name . '" submitted! It will appear publicly once an Admin approves it.');
    header('Location: ' . app_url('public/dashboard_manager.php'));
    exit;
}

if ($action === 'add_room') {
    $hostelId         = filter_input(INPUT_POST, 'hostel_id', FILTER_VALIDATE_INT);
    $roomNumber       = trim((string) ($_POST['room_number'] ?? ''));
    $roomType         = trim((string) ($_POST['room_type'] ?? ''));
    $pricePerSemester = filter_input(INPUT_POST, 'price_per_semester', FILTER_VALIDATE_FLOAT);
    $totalBeds        = filter_input(INPUT_POST, 'total_beds', FILTER_VALIDATE_INT);

    $allowedTypes = ['1-in-1', '2-in-1', '3-in-1', '4-in-1'];

    if (
        $hostelId === false || $hostelId === null || $hostelId <= 0
        || $roomNumber === ''
        || !in_array($roomType, $allowedTypes, true)
        || $pricePerSemester === false || $pricePerSemester <= 0
        || $totalBeds === false || $totalBeds === null || $totalBeds < 1 || $totalBeds > 12
    ) {
        set_flash('error', 'Please enter valid room specifications.');
        header('Location: ' . app_url('public/dashboard_manager.php'));
        exit;
    }

    // Verify manager owns this hostel
    $ownerStmt = $pdo->prepare('SELECT hostel_id FROM hostels WHERE hostel_id = ? AND manager_id = ? LIMIT 1');
    $ownerStmt->execute([$hostelId, $managerId]);
    if (!$ownerStmt->fetch()) {
        set_flash('error', 'You do not have permission to add rooms to that hostel.');
        header('Location: ' . app_url('public/dashboard_manager.php'));
        exit;
    }

    // Check duplicate room number in same hostel
    $dupStmt = $pdo->prepare('SELECT room_id FROM rooms WHERE hostel_id = ? AND room_number = ? LIMIT 1');
    $dupStmt->execute([$hostelId, $roomNumber]);
    if ($dupStmt->fetch()) {
        set_flash('error', 'Room ' . $roomNumber . ' already exists in that hostel.');
        header('Location: ' . app_url('public/dashboard_manager.php'));
        exit;
    }

    $insertRoomStmt = $pdo->prepare(
        'INSERT INTO rooms (hostel_id, room_number, room_type, price_per_semester, total_beds, available_beds)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertRoomStmt->execute([
        $hostelId,
        $roomNumber,
        $roomType,
        round($pricePerSemester, 2),
        $totalBeds,
        $totalBeds,
    ]);

    set_flash('success', 'Room ' . $roomNumber . ' (' . $roomType . ') added successfully.');
    header('Location: ' . app_url('public/dashboard_manager.php'));
    exit;
}

if ($action === 'update_ticket_status') {
    $ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
    $status   = trim((string) ($_POST['status'] ?? ''));

    if (
        $ticketId === false || $ticketId === null || $ticketId <= 0
        || !in_array($status, ['Open', 'In Progress', 'Resolved'], true)
    ) {
        set_flash('error', 'Invalid ticket status update request.');
        header('Location: ' . app_url('public/dashboard_manager.php'));
        exit;
    }

    // Update only if the ticket belongs to a room in a hostel owned by this manager
    $updateStmt = $pdo->prepare(
        'UPDATE maintenance_tickets t
         INNER JOIN rooms r ON t.room_id = r.room_id
         INNER JOIN hostels h ON r.hostel_id = h.hostel_id
         SET t.status = ?
         WHERE t.ticket_id = ? AND h.manager_id = ?'
    );
    $updateStmt->execute([$status, $ticketId, $managerId]);

    if ($updateStmt->rowCount() > 0) {
        set_flash('success', 'Ticket #' . $ticketId . ' updated to "' . $status . '".');
    } else {
        set_flash('info', 'No status change applied (ticket already at that status or unauthorized).');
    }

    header('Location: ' . app_url('public/dashboard_manager.php'));
    exit;
}

set_flash('error', 'Unsupported manager action.');
header('Location: ' . app_url('public/dashboard_manager.php'));
exit;
