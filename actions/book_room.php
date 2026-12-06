<?php
/**
 * Room Booking & Paystack Sandbox Initialization Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . app_url('public/index.php'));
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Security token mismatch. Please refresh and try again.');
    header('Location: ' . app_url('public/index.php'));
    exit;
}

$pdo = get_db_connection();
$user = current_user();
$studentId = $user['user_id'];
$roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);

if ($roomId === false || $roomId === null || $roomId <= 0) {
    set_flash('error', 'Invalid room selected.');
    header('Location: ' . app_url('public/index.php'));
    exit;
}

// Fetch room and verify hostel is approved and beds are available
$stmt = $pdo->prepare(
    'SELECT
        r.room_id,
        r.room_number,
        r.room_type,
        r.price_per_semester,
        r.available_beds,
        h.name AS hostel_name,
        h.location,
        h.is_approved
     FROM rooms r
     INNER JOIN hostels h ON r.hostel_id = h.hostel_id
     WHERE r.room_id = ?
     LIMIT 1'
);
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room || !(bool) $room['is_approved']) {
    set_flash('error', 'The selected room is unavailable or its hostel is not approved.');
    header('Location: ' . app_url('public/index.php'));
    exit;
}

if ((int) $room['available_beds'] <= 0) {
    set_flash('error', 'Sorry, Room ' . $room['room_number'] . ' has no available beds left.');
    header('Location: ' . app_url('public/index.php'));
    exit;
}

// Prevent duplicate confirmed booking by the same student in the same room
$dupStmt = $pdo->prepare(
    "SELECT booking_id FROM bookings WHERE student_id = ? AND room_id = ? AND status = 'Confirmed' LIMIT 1"
);
$dupStmt->execute([$studentId, $roomId]);
if ($dupStmt->fetch()) {
    set_flash('info', 'You already have a confirmed booking in Room ' . $room['room_number'] . '.');
    header('Location: ' . app_url('public/dashboard_student.php'));
    exit;
}

// Generate unique Paystack reference and create Pending booking
$reference = 'HH_' . strtoupper(bin2hex(random_bytes(6)));
$amountGhs = (float) $room['price_per_semester'];

$insertStmt = $pdo->prepare(
    "INSERT INTO bookings (student_id, room_id, paystack_reference, amount_paid, status)
     VALUES (?, ?, ?, ?, 'Pending')"
);
$insertStmt->execute([$studentId, $roomId, $reference, $amountGhs]);
$bookingId = (int) $pdo->lastInsertId();

$paystackError = null;

if (is_paystack_configured()) {
    $callbackUrl = full_app_url('actions/verify_payment.php');
    $payload = [
        'email'        => $user['email'],
        'amount'       => (int) round($amountGhs * 100), // Paystack expects amount in pesewas
        'currency'     => 'GHS',
        'reference'    => $reference,
        'callback_url' => $callbackUrl,
        'metadata'     => [
            'booking_id' => $bookingId,
            'room_id'    => $roomId,
            'student_id' => $studentId,
            'hostel'     => $room['hostel_name'],
            'room'       => $room['room_number'],
        ],
    ];

    $ch = curl_init('https://api.paystack.co/transaction/initialize');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
    ]);

    $responseBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($responseBody !== false && $httpCode >= 200 && $httpCode < 300) {
        $decoded = json_decode($responseBody, true);
        if (!empty($decoded['status']) && !empty($decoded['data']['authorization_url'])) {
            header('Location: ' . $decoded['data']['authorization_url']);
            exit;
        }
        $paystackError = (string) ($decoded['message'] ?? 'Unable to initialize Paystack checkout.');
    } else {
        $paystackError = $curlErr !== '' ? ('Network error: ' . $curlErr) : ('Paystack HTTP ' . $httpCode);
    }
} else {
    $paystackError = 'Paystack test API keys are currently set to placeholders in config/db.php.';
}

// Offline / Sandbox Fallback Checkout Screen
$_SESSION['sandbox_fallback_ref'] = $reference;

$pageTitle = 'HostelHub | Sandbox Checkout Fallback';
$activeNav = 'dashboard';
require_once __DIR__ . '/../public/includes/header.php';
?>

<section class="container auth-wrapper">
    <div class="auth-card auth-card-wide">
        <div class="auth-header">
            <span class="badge badge-warning">Paystack Sandbox Mode</span>
            <h1>Pending Booking Created</h1>
            <p><?= e($paystackError) ?> You can simulate a successful sandbox payment below for offline testing.</p>
        </div>

        <div class="summary-box">
            <div class="summary-row">
                <span>Booking Reference</span>
                <strong><code><?= e($reference) ?></code></strong>
            </div>
            <div class="summary-row">
                <span>Hostel</span>
                <strong><?= e($room['hostel_name']) ?> (<?= e($room['location']) ?>)</strong>
            </div>
            <div class="summary-row">
                <span>Room</span>
                <strong>Room <?= e($room['room_number']) ?> (<?= e($room['room_type']) ?>)</strong>
            </div>
            <div class="summary-row">
                <span>Amount Due</span>
                <strong>GHS <?= number_format($amountGhs, 2) ?></strong>
            </div>
        </div>

        <div class="checkout-actions">
            <form action="<?= e(app_url('actions/verify_payment.php')) ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="reference" value="<?= e($reference) ?>">
                <input type="hidden" name="simulate" value="1">
                <button type="submit" class="btn btn-teal btn-block">
                    Simulate Sandbox Success
                </button>
            </form>

            <a href="<?= e(app_url('public/dashboard_student.php')) ?>" class="btn btn-secondary btn-block">
                Return to Student Dashboard
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../public/includes/footer.php'; ?>
