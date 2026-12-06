<?php
/**
 * Paystack Payment Verification & ACID Bed Allocation Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_guard.php';

require_login();

$pdo = get_db_connection();
$user = current_user();

$reference = trim((string) ($_REQUEST['reference'] ?? $_REQUEST['trxref'] ?? ''));
$isSimulate = (string) ($_POST['simulate'] ?? '') === '1';

if ($reference === '') {
    set_flash('error', 'Missing payment reference.');
    header('Location: ' . app_url(dashboard_path_for_role($user['role'])));
    exit;
}

// Fetch the booking record first to verify ownership and amount
$lookupStmt = $pdo->prepare(
    'SELECT booking_id, student_id, room_id, paystack_reference, amount_paid, status
     FROM bookings
     WHERE paystack_reference = ?
     LIMIT 1'
);
$lookupStmt->execute([$reference]);
$booking = $lookupStmt->fetch();

if (!$booking) {
    set_flash('error', 'Booking reference not found.');
    header('Location: ' . app_url(dashboard_path_for_role($user['role'])));
    exit;
}

if ((int) $booking['student_id'] !== $user['user_id'] && $user['role'] !== 'admin') {
    set_flash('error', 'You are not authorized to verify this booking.');
    header('Location: ' . app_url(dashboard_path_for_role($user['role'])));
    exit;
}

// Idempotent redirect if already confirmed
if ($booking['status'] === 'Confirmed') {
    header('Location: ' . app_url('public/receipt.php?ref=' . urlencode($reference)));
    exit;
}

if ($booking['status'] === 'Cancelled') {
    set_flash('error', 'This booking has already been cancelled.');
    header('Location: ' . app_url('public/dashboard_student.php'));
    exit;
}

$verified = false;
$verificationError = 'Payment verification failed.';

if ($isSimulate) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Invalid security token for sandbox simulation.');
        header('Location: ' . app_url('public/dashboard_student.php'));
        exit;
    }

    $fallbackAllowed = !is_paystack_configured()
        || (isset($_SESSION['sandbox_fallback_ref']) && $_SESSION['sandbox_fallback_ref'] === $reference);

    if ($fallbackAllowed) {
        $verified = true;
        unset($_SESSION['sandbox_fallback_ref']);
    } else {
        $verificationError = 'Sandbox simulation is disabled when live Paystack keys are active.';
    }
} else {
    if (!is_paystack_configured()) {
        $verificationError = 'Paystack API keys are not configured. Use sandbox simulation from checkout.';
    } else {
        $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                'Accept: application/json',
            ],
        ]);

        $responseBody = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($responseBody !== false && $httpCode >= 200 && $httpCode < 300) {
            $decoded = json_decode($responseBody, true);
            $data = $decoded['data'] ?? [];
            $expectedSubunits = (int) round((float) $booking['amount_paid'] * 100);

            if (
                !empty($decoded['status'])
                && ($data['status'] ?? '') === 'success'
                && (int) ($data['amount'] ?? 0) >= $expectedSubunits
            ) {
                $verified = true;
            } else {
                $verificationError = 'Paystack transaction status: ' . ($data['status'] ?? 'unverified');
            }
        } else {
            $verificationError = $curlErr !== '' ? ('Paystack verification error: ' . $curlErr) : ('Paystack HTTP ' . $httpCode);
        }
    }
}

if (!$verified) {
    set_flash('error', $verificationError);
    header('Location: ' . app_url('public/dashboard_student.php'));
    exit;
}

// ACID Transaction: Lock booking and room rows, verify bed count, decrement & confirm
try {
    $pdo->beginTransaction();

    $lockBookingStmt = $pdo->prepare(
        'SELECT booking_id, room_id, status FROM bookings WHERE paystack_reference = ? FOR UPDATE'
    );
    $lockBookingStmt->execute([$reference]);
    $lockedBooking = $lockBookingStmt->fetch();

    if (!$lockedBooking) {
        $pdo->rollBack();
        set_flash('error', 'Booking record could not be locked.');
        header('Location: ' . app_url('public/dashboard_student.php'));
        exit;
    }

    if ($lockedBooking['status'] === 'Confirmed') {
        $pdo->commit();
        header('Location: ' . app_url('public/receipt.php?ref=' . urlencode($reference)));
        exit;
    }

    $lockRoomStmt = $pdo->prepare(
        'SELECT room_id, available_beds FROM rooms WHERE room_id = ? FOR UPDATE'
    );
    $lockRoomStmt->execute([(int) $lockedBooking['room_id']]);
    $lockedRoom = $lockRoomStmt->fetch();

    if (!$lockedRoom || (int) $lockedRoom['available_beds'] <= 0) {
        $cancelStmt = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE booking_id = ?");
        $cancelStmt->execute([(int) $lockedBooking['booking_id']]);
        $pdo->commit();

        set_flash('error', 'Sorry, the last bed in this room was taken before payment completed. Booking cancelled.');
        header('Location: ' . app_url('public/dashboard_student.php'));
        exit;
    }

    $decrementStmt = $pdo->prepare(
        'UPDATE rooms SET available_beds = available_beds - 1 WHERE room_id = ?'
    );
    $decrementStmt->execute([(int) $lockedRoom['room_id']]);

    $confirmStmt = $pdo->prepare(
        "UPDATE bookings SET status = 'Confirmed' WHERE booking_id = ?"
    );
    $confirmStmt->execute([(int) $lockedBooking['booking_id']]);

    $pdo->commit();

    set_flash('success', 'Payment verified! Your bed space is confirmed.');
    header('Location: ' . app_url('public/receipt.php?ref=' . urlencode($reference)));
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'An unexpected database error occurred while confirming your booking.');
    header('Location: ' . app_url('public/dashboard_student.php'));
    exit;
}
