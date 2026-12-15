<?php
/**
 * ZAIKA Restaurant - Home Page Booking Change & Cancellation Request Endpoint
 * Stores all customer requests in booking_requests linked to bookings,
 * with initial status = 'Pending' until reviewed and approved.
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse([
        'success' => false,
        'message' => 'Invalid request method. Please submit the request form.',
    ], 405);
}

$customerName = trim((string) ($_POST['customer_name'] ?? ''));
$rawPhone = trim((string) ($_POST['phone'] ?? $_POST['phone_number'] ?? ''));
$normalizedPhone = normalizePhone($rawPhone);
$bookingCode = strtoupper(trim((string) ($_POST['booking_code'] ?? '')));
$requestTypeRaw = strtolower(trim((string) ($_POST['request_type'] ?? '')));
$message = trim((string) ($_POST['message'] ?? ''));

// Normalize request type to 'Change' or 'Cancellation'
$requestTypeMap = [
    'change' => 'Change',
    'update' => 'Change',
    'cancellation' => 'Cancellation',
    'cancel' => 'Cancellation',
];
$requestType = $requestTypeMap[$requestTypeRaw] ?? '';

// Server-side validation
if ($customerName === '' || mb_strlen($customerName) < 2 || mb_strlen($customerName) > 150) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please enter your full name (2 to 150 characters).',
    ], 400);
}

if ($normalizedPhone === '' || strlen($normalizedPhone) < 7 || strlen($normalizedPhone) > 15) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please enter the valid phone number used for your booking (7 to 15 digits).',
    ], 400);
}

if ($requestType === '') {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please select either Booking Change or Booking Cancellation.',
    ], 400);
}

if ($message === '' || mb_strlen($message) < 5 || mb_strlen($message) > 1500) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Please enter your request details (5 to 1500 characters).',
    ], 400);
}

try {
    $pdo = getDbConnection();
    releaseExpiredReservations($pdo);
    $pdo->beginTransaction();

    // Find linked booking in bookings table
    if ($bookingCode !== '') {
        $findStmt = $pdo->prepare(
            "SELECT id, booking_code, customer_name, phone, table_number, booking_date, booking_time, status
             FROM bookings
             WHERE booking_code = :code
               AND REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '(', ''), ')', '') = :phone
             LIMIT 1
             FOR UPDATE"
        );
        $findStmt->execute([
            ':code' => $bookingCode,
            ':phone' => $normalizedPhone,
        ]);
    } else {
        $findStmt = $pdo->prepare(
            "SELECT id, booking_code, customer_name, phone, table_number, booking_date, booking_time, status
             FROM bookings
             WHERE REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '(', ''), ')', '') = :phone
               AND status NOT IN ('Cancelled', 'cancelled')
             ORDER BY id DESC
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
            'message' => 'No active reservation was found matching this phone number' . ($bookingCode !== '' ? ' and booking code' : '') . '. Please verify your booking details.',
        ], 404);
    }

    $bookingId = (int) $booking['id'];
    $matchedCode = (string) $booking['booking_code'];
    $bookedTableNum = isset($booking['table_number']) ? (int) $booking['table_number'] : 0;

    if ($requestType === 'Cancellation') {
        // 1. Save cancellation request in booking_requests linked to booking_id
        $insReq = $pdo->prepare(
            "INSERT INTO booking_requests
             (booking_id, customer_name, phone, request_type, message, status, created_at, updated_at)
             VALUES
             (:booking_id, :customer_name, :phone, 'Cancellation', :message, 'Cancelled', NOW(), NOW())"
        );
        $insReq->execute([
            ':booking_id' => $bookingId,
            ':customer_name' => $customerName,
            ':phone' => $normalizedPhone,
            ':message' => $message,
        ]);
        $requestId = (int) $pdo->lastInsertId();

        // 2. Mark booking as Cancelled in bookings
        $updBooking = $pdo->prepare(
            "UPDATE bookings
             SET status = 'Cancelled', updated_at = NOW()
             WHERE id = :bid"
        );
        $updBooking->execute([':bid' => $bookingId]);

        // 3. Release the reserved slot so the table becomes AVAILABLE again immediately
        $updSlot = $pdo->prepare(
            "UPDATE reserved_slots
             SET status = 'Cancelled'
             WHERE booking_id = :bid"
        );
        $updSlot->execute([':bid' => $bookingId]);

        // 4. Update restaurant_tables.booking_status back to AVAILABLE
        if ($bookedTableNum > 0) {
            syncRestaurantTableStatus($pdo, $bookedTableNum);
        }

        $pdo->commit();

        sendJsonResponse([
            'success' => true,
            'request_id' => $requestId,
            'booking_id' => $bookingId,
            'booking_code' => $matchedCode,
            'table_number' => $bookedTableNum,
            'request_type' => 'Cancellation',
            'status' => 'Cancelled',
            'table_status' => 'AVAILABLE',
            'message' => "Your booking ({$matchedCode}" . ($bookedTableNum > 0 ? " - Table {$bookedTableNum}" : '') . ") has been cancelled and saved. The table is now AVAILABLE again.",
        ], 200);
    }

    // Otherwise: Booking Change Request (initially Pending until reviewed and approved)
    $insReq = $pdo->prepare(
        "INSERT INTO booking_requests
         (booking_id, customer_name, phone, request_type, message, status, created_at, updated_at)
         VALUES
         (:booking_id, :customer_name, :phone, :request_type, :message, 'Pending', NOW(), NOW())"
    );
    $insReq->execute([
        ':booking_id' => $bookingId,
        ':customer_name' => $customerName,
        ':phone' => $normalizedPhone,
        ':request_type' => $requestType,
        ':message' => $message,
    ]);

    $requestId = (int) $pdo->lastInsertId();
    $pdo->commit();

    sendJsonResponse([
        'success' => true,
        'request_id' => $requestId,
        'booking_id' => $bookingId,
        'booking_code' => $matchedCode,
        'request_type' => $requestType,
        'status' => 'Pending',
        'message' => "Your {$requestType} request for booking {$matchedCode} has been submitted with status Pending. Our team will review and approve it shortly.",
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendJsonResponse([
        'success' => false,
        'message' => 'A server error occurred while submitting your request. Please try again.',
    ], 500);
}
