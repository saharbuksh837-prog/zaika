<?php
/**
 * ZAIKA Restaurant - Homepage Booking Update & Cancellation Request Endpoint
 * Stores all requests in booking_requests linked to user_input.
 * On cancellation: clears active booking session_id, marks booking cancelled,
 * releases the booked table, and allows immediate rebooking.
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse([
        'success' => false,
        'message' => 'Invalid request method. Please submit the request form.',
    ], 405);
}

$sessionId = startSecureSession();
$ip = getClientIp();

$rawPhone = trim((string) ($_POST['phone_number'] ?? ''));
$normalizedPhone = normalizePhone($rawPhone);
$bookingIdInput = isset($_POST['booking_id']) && trim((string) $_POST['booking_id']) !== ''
    ? (int) preg_replace('/\D+/', '', (string) $_POST['booking_id'])
    : 0;
$requestType = strtolower(trim((string) ($_POST['request_type'] ?? '')));
$message = trim((string) ($_POST['message'] ?? ''));
$newDate = trim((string) ($_POST['new_date'] ?? ''));
$newTime = trim((string) ($_POST['new_time'] ?? ''));
$newGuests = trim((string) ($_POST['new_guests'] ?? ''));

// Server-side validation
if ($normalizedPhone === '' || strlen($normalizedPhone) < 7 || strlen($normalizedPhone) > 15) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please enter a valid phone number used for your booking (7 to 15 digits).',
    ], 400);
}

if (!in_array($requestType, ['update', 'cancellation'], true)) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please choose either a Booking Update Request or a Booking Cancellation Request.',
    ], 400);
}

if ($message === '' || mb_strlen($message) < 3 || mb_strlen($message) > 1000) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please enter a message describing your request (3 to 1000 characters).',
    ], 400);
}

if ($requestType === 'update') {
    if ($newDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please provide a valid updated date (YYYY-MM-DD).',
        ], 400);
    }
    if ($newTime !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $newTime)) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please provide a valid updated time (HH:MM).',
        ], 400);
    }
    if (mb_strlen($newGuests) > 50) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Invalid guest selection.',
        ], 400);
    }
}

try {
    $pdo = getDbConnection();

    if ($requestType === 'update' && $newDate !== '') {
        $todayRow = $pdo->query("SELECT CURDATE() AS today")->fetch();
        $todayStr = $todayRow ? (string) $todayRow['today'] : date('Y-m-d');
        if ($newDate < $todayStr) {
            sendJsonResponse([
                'success' => false,
                'message' => 'Updated reservation date cannot be in the past.',
            ], 400);
        }
    }

    $pdo->beginTransaction();

    // Locate the user's active booking (optionally narrowed by booking ID)
    if ($bookingIdInput > 0) {
        $findStmt = $pdo->prepare(
            "SELECT u.id, u.table_id, u.full_name, u.phone_number, u.date, u.time, u.guests, u.session_id, u.status,
                    t.table_number
             FROM user_input u
             LEFT JOIN tables t ON t.id = u.table_id
             WHERE u.id = :bid
               AND REPLACE(REPLACE(REPLACE(REPLACE(u.phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone
               AND u.status = 'active'
             LIMIT 1
             FOR UPDATE"
        );
        $findStmt->execute([
            ':bid' => $bookingIdInput,
            ':phone' => $normalizedPhone,
        ]);
    } else {
        $findStmt = $pdo->prepare(
            "SELECT u.id, u.table_id, u.full_name, u.phone_number, u.date, u.time, u.guests, u.session_id, u.status,
                    t.table_number
             FROM user_input u
             LEFT JOIN tables t ON t.id = u.table_id
             WHERE REPLACE(REPLACE(REPLACE(REPLACE(u.phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone
               AND u.status = 'active'
             ORDER BY u.id DESC
             LIMIT 1
             FOR UPDATE"
        );
        $findStmt->execute([':phone' => $normalizedPhone]);
    }

    $booking = $findStmt->fetch();

    if (!$booking) {
        $pdo->rollBack();
        sendJsonResponse([
            'success' => false,
            'message' => 'No active booking was found for this phone number. Please double-check your phone number or booking reference.',
        ], 404);
    }

    $bookingId = (int) $booking['id'];
    $tableId = (int) $booking['table_id'];
    $tableNumber = !empty($booking['table_number']) ? (int) $booking['table_number'] : $tableId;
    $refCode = 'ZAIKA-' . str_pad((string) $bookingId, 4, '0', STR_PAD_LEFT);

    if ($requestType === 'cancellation') {
        // 1. Record cancellation request in booking_requests linked to original booking
        $insReq = $pdo->prepare(
            "INSERT INTO booking_requests
             (booking_id, phone_number, request_type, message, requested_date, requested_time, requested_guests, ipaddress, request_status, created_at)
             VALUES (:booking_id, :phone, 'cancellation', :message, NULL, NULL, NULL, :ip, 'cancelled', NOW())"
        );
        $insReq->execute([
            ':booking_id' => $bookingId,
            ':phone' => $normalizedPhone,
            ':message' => $message,
            ':ip' => $ip,
        ]);
        $requestId = (int) $pdo->lastInsertId();

        // 2. Delete active booking session_id and update booking status to cancelled
        $updBooking = $pdo->prepare(
            "UPDATE user_input
             SET session_id = '', status = 'cancelled'
             WHERE id = :id"
        );
        $updBooking->execute([':id' => $bookingId]);

        // 3. Free the table back to Available
        $freeTable = $pdo->prepare(
            "UPDATE tables
             SET status = 'Available'
             WHERE id = :table_id"
        );
        $freeTable->execute([':table_id' => $tableId]);

        // 4. Clear any duplicate-phone attempt lock for this phone so user can rebook immediately
        $clearPhoneAttempts = $pdo->prepare(
            "DELETE FROM field_login_attempt
             WHERE phone = :phone"
        );
        $clearPhoneAttempts->execute([':phone' => $normalizedPhone]);

        $pdo->commit();

        // Also clear active booking reference from PHP session
        unset($_SESSION['active_booking_id']);
        if (!empty($booking['session_id']) && $booking['session_id'] === $sessionId) {
            session_regenerate_id(true);
        }

        sendJsonResponse([
            'success' => true,
            'request_type' => 'cancellation',
            'request_id' => $requestId,
            'booking_id' => $bookingId,
            'reference_code' => $refCode,
            'table_number' => $tableNumber,
            'can_rebook' => true,
            'message' => "Your booking ({$refCode} - Table {$tableNumber}) has been cancelled and recorded. Your active session has been cleared and you can immediately book a new table.",
        ], 200);
    }

    // Otherwise: Booking Update Request
    $updatedDate = $newDate !== '' ? $newDate : (string) $booking['date'];
    $updatedTime = $newTime !== '' ? $newTime : (string) $booking['time'];
    $updatedGuests = $newGuests !== '' ? $newGuests : (string) $booking['guests'];

    // 1. Record update request in booking_requests linked to original booking
    $insUpd = $pdo->prepare(
        "INSERT INTO booking_requests
         (booking_id, phone_number, request_type, message, requested_date, requested_time, requested_guests, ipaddress, request_status, created_at)
         VALUES (:booking_id, :phone, 'update', :message, :rdate, :rtime, :rguests, :ip, 'updated', NOW())"
    );
    $insUpd->execute([
        ':booking_id' => $bookingId,
        ':phone' => $normalizedPhone,
        ':message' => $message,
        ':rdate' => $newDate !== '' ? $newDate : null,
        ':rtime' => $newTime !== '' ? $newTime : null,
        ':rguests' => $newGuests !== '' ? $newGuests : null,
        ':ip' => $ip,
    ]);
    $requestId = (int) $pdo->lastInsertId();

    // 2. Apply any requested date/time/guests changes directly to user_input
    if ($newDate !== '' || $newTime !== '' || $newGuests !== '') {
        $updUserInput = $pdo->prepare(
            "UPDATE user_input
             SET date = :date, time = :time, guests = :guests
             WHERE id = :id"
        );
        $updUserInput->execute([
            ':date' => $updatedDate,
            ':time' => $updatedTime,
            ':guests' => $updatedGuests,
            ':id' => $bookingId,
        ]);
    }

    $pdo->commit();

    sendJsonResponse([
        'success' => true,
        'request_type' => 'update',
        'request_id' => $requestId,
        'booking_id' => $bookingId,
        'reference_code' => $refCode,
        'table_number' => $tableNumber,
        'updated_booking' => [
            'date' => $updatedDate,
            'time' => $updatedTime,
            'guests' => $updatedGuests,
        ],
        'message' => "Your update request for booking {$refCode} (Table {$tableNumber}) has been recorded in our database.",
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendJsonResponse([
        'success' => false,
        'message' => 'A server error occurred while saving your request. Please try again.',
    ], 500);
}
