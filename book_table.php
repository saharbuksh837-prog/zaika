<?php
/**
 * ZAIKA Restaurant - Book a Table Backend Endpoint
 * Handles table verification, duplicate/5-hour booking prevention, and backend rate limiting.
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse([
        'success' => false,
        'blocked' => false,
        'message' => 'Invalid request method. Please submit the booking form.',
    ], 405);
}

$sessionId = startSecureSession();
$ip = getClientIp();

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$rawPhone = trim((string) ($_POST['phone_number'] ?? ''));
$normalizedPhone = normalizePhone($rawPhone);
$date = trim((string) ($_POST['date'] ?? ''));
$time = trim((string) ($_POST['time'] ?? ''));
$guests = trim((string) ($_POST['guests'] ?? ''));
$tableId = isset($_POST['table_id']) ? (int) $_POST['table_id'] : 0;

try {
    $pdo = getDbConnection();

    // STEP 1: Check active blocks (auto-unblocks expired timeouts automatically)
    $activeBlock = getActiveBlockStatus($pdo, $ip, $sessionId, $normalizedPhone);
    if ($activeBlock['blocked']) {
        sendJsonResponse([
            'success' => false,
            'blocked' => true,
            'remaining_seconds' => $activeBlock['remaining_seconds'],
            'message' => $activeBlock['message'],
        ], 429);
    }

    // STEP 2: Check duplicate / active booking / 30-second cooldown for submitted phone number
    if (strlen($normalizedPhone) >= 7) {
        $dupStmt = $pdo->prepare(
            "SELECT u.id, u.table_id, u.status, u.ipaddress, t.table_number,
                    TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(u.created_at, INTERVAL :cooldown SECOND)) AS secs_left
             FROM user_input u
             LEFT JOIN tables t ON t.id = u.table_id
             WHERE (
                     REPLACE(REPLACE(REPLACE(REPLACE(u.phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone1
                     AND u.status = 'active'
                     AND u.created_at > DATE_SUB(NOW(), INTERVAL :cooldown1 SECOND)
                   )
                OR (
                     REPLACE(REPLACE(REPLACE(REPLACE(u.phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone2
                     AND u.ipaddress = :ip
                     AND u.created_at > DATE_SUB(NOW(), INTERVAL :cooldown2 SECOND)
                   )
             ORDER BY u.id DESC
             LIMIT 1"
        );
        $dupStmt->bindValue(':cooldown', BOOKING_COOLDOWN_SECONDS, PDO::PARAM_INT);
        $dupStmt->bindValue(':phone1', $normalizedPhone, PDO::PARAM_STR);
        $dupStmt->bindValue(':cooldown1', BOOKING_COOLDOWN_SECONDS, PDO::PARAM_INT);
        $dupStmt->bindValue(':phone2', $normalizedPhone, PDO::PARAM_STR);
        $dupStmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $dupStmt->bindValue(':cooldown2', BOOKING_COOLDOWN_SECONDS, PDO::PARAM_INT);
        $dupStmt->execute();
        $existingBooking = $dupStmt->fetch();

        if ($existingBooking) {
            // Track repeated wrong/duplicate attempts for this phone number (5 in 1 min -> 30s block)
            $dupRate = recordBookingAttempt($pdo, $ip, $sessionId, $normalizedPhone, true);
            if ($dupRate['blocked']) {
                sendJsonResponse([
                    'success' => false,
                    'blocked' => true,
                    'remaining_seconds' => $dupRate['remaining_seconds'],
                    'message' => $dupRate['message'],
                ], 429);
            }

            $existingTableLabel = !empty($existingBooking['table_number'])
                ? 'Table ' . (int) $existingBooking['table_number']
                : 'a table';

            $secsLeft = isset($existingBooking['secs_left']) ? max(1, (int) $existingBooking['secs_left']) : BOOKING_COOLDOWN_SECONDS;
            $cooldownNote = " Please wait {$secsLeft}s before booking again.";

            sendJsonResponse([
                'success' => false,
                'blocked' => false,
                'already_booked' => true,
                'message' => "You already have a table booked ({$existingTableLabel}). You can only book one table once within "
                    . BOOKING_COOLDOWN_SECONDS
                    . " seconds using the same phone number and IP address.{$cooldownNote}",
            ], 409);
        }
    }

    // STEP 3: General rate limiting (5 clicks in 1 min -> 1 min block; repeat -> 10 min block)
    $generalRate = recordBookingAttempt($pdo, $ip, $sessionId, '', false);
    if ($generalRate['blocked']) {
        sendJsonResponse([
            'success' => false,
            'blocked' => true,
            'remaining_seconds' => $generalRate['remaining_seconds'],
            'message' => $generalRate['message'],
        ], 429);
    }

    // STEP 4: Backend validation of all booking form fields
    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 255) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Please enter your full name (at least 2 characters).',
        ], 400);
    }

    if ($normalizedPhone === '' || strlen($normalizedPhone) < 7 || strlen($normalizedPhone) > 15) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Please enter a valid phone number (7 to 15 digits).',
        ], 400);
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Please select a valid reservation date.',
        ], 400);
    }

    $todayRow = $pdo->query("SELECT CURDATE() AS today")->fetch();
    $todayStr = $todayRow ? (string) $todayRow['today'] : date('Y-m-d');
    if ($date < $todayStr) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Reservation date cannot be in the past.',
        ], 400);
    }

    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Please select a valid reservation time.',
        ], 400);
    }

    if ($guests === '' || mb_strlen($guests) > 50) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Please select the number of guests.',
        ], 400);
    }

    if ($tableId <= 0) {
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Please select an available table.',
        ], 400);
    }

    // STEP 5: Atomic transaction to prevent double booking & concurrent bot inserts
    $pdo->beginTransaction();

    // Re-check duplicate booking inside transaction (within 30-second cooldown)
    $recheckStmt = $pdo->prepare(
        "SELECT u.id, t.table_number
         FROM user_input u
         LEFT JOIN tables t ON t.id = u.table_id
         WHERE (
                 REPLACE(REPLACE(REPLACE(REPLACE(u.phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone1
                 AND u.status = 'active'
                 AND u.created_at > DATE_SUB(NOW(), INTERVAL :cooldown1 SECOND)
               )
            OR (
                 REPLACE(REPLACE(REPLACE(REPLACE(u.phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone2
                 AND u.ipaddress = :ip
                 AND u.created_at > DATE_SUB(NOW(), INTERVAL :cooldown2 SECOND)
               )
         LIMIT 1
         FOR UPDATE"
    );
    $recheckStmt->bindValue(':phone1', $normalizedPhone, PDO::PARAM_STR);
    $recheckStmt->bindValue(':cooldown1', BOOKING_COOLDOWN_SECONDS, PDO::PARAM_INT);
    $recheckStmt->bindValue(':phone2', $normalizedPhone, PDO::PARAM_STR);
    $recheckStmt->bindValue(':ip', $ip, PDO::PARAM_STR);
    $recheckStmt->bindValue(':cooldown2', BOOKING_COOLDOWN_SECONDS, PDO::PARAM_INT);
    $recheckStmt->execute();
    $concurrentDup = $recheckStmt->fetch();

    if ($concurrentDup) {
        $pdo->rollBack();
        $existingTableLabel = !empty($concurrentDup['table_number'])
            ? 'Table ' . (int) $concurrentDup['table_number']
            : 'a table';
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'already_booked' => true,
            'message' => "You already have a table booked ({$existingTableLabel}). You can only book once within "
                . BOOKING_COOLDOWN_SECONDS . ' seconds using the same phone number and IP address.',
        ], 409);
    }

    // Mark any prior expired (>30s) active booking for this phone number as completed
    $expirePrevStmt = $pdo->prepare(
        "UPDATE user_input
         SET status = 'completed'
         WHERE REPLACE(REPLACE(REPLACE(REPLACE(phone_number, '-', ''), ' ', ''), '(', ''), ')', '') = :phone
           AND status = 'active'
           AND created_at <= DATE_SUB(NOW(), INTERVAL :cooldown SECOND)"
    );
    $expirePrevStmt->bindValue(':phone', $normalizedPhone, PDO::PARAM_STR);
    $expirePrevStmt->bindValue(':cooldown', BOOKING_COOLDOWN_SECONDS, PDO::PARAM_INT);
    $expirePrevStmt->execute();

    // Lock the requested table row
    $tableStmt = $pdo->prepare(
        "SELECT id, table_number, seats, status
         FROM tables
         WHERE id = :table_id
         FOR UPDATE"
    );
    $tableStmt->execute([':table_id' => $tableId]);
    $table = $tableStmt->fetch();

    if (!$table) {
        $pdo->rollBack();
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'The selected table does not exist. Please choose a valid table.',
        ], 404);
    }

    if (strtolower((string) $table['status']) !== 'available') {
        $pdo->rollBack();
        sendJsonResponse([
            'success' => false,
            'blocked' => false,
            'message' => 'Table ' . (int) $table['table_number'] . ' is already booked. Please choose another available table.',
        ], 409);
    }

    // Mark table as Booked
    $updTable = $pdo->prepare("UPDATE tables SET status = 'Booked' WHERE id = :table_id");
    $updTable->execute([':table_id' => $tableId]);

    // Insert booking into user_input
    $insBooking = $pdo->prepare(
        "INSERT INTO user_input
         (table_id, full_name, phone_number, date, time, guests, session_id, ipaddress, status, created_at)
         VALUES (:table_id, :full_name, :phone_number, :date, :time, :guests, :session_id, :ipaddress, 'active', NOW())"
    );
    $insBooking->execute([
        ':table_id' => $tableId,
        ':full_name' => $fullName,
        ':phone_number' => $normalizedPhone,
        ':date' => $date,
        ':time' => $time,
        ':guests' => $guests,
        ':session_id' => $sessionId,
        ':ipaddress' => $ip,
    ]);

    $bookingId = (int) $pdo->lastInsertId();
    $pdo->commit();

    $tableNumber = (int) $table['table_number'];
    $seats = (int) $table['seats'];

    sendJsonResponse([
        'success' => true,
        'blocked' => false,
        'message' => "Booking confirmed! Table {$tableNumber} ({$seats} Seats) has been reserved for {$fullName} on {$date} at {$time} ({$guests}).",
        'booking' => [
            'id' => $bookingId,
            'table_id' => $tableId,
            'table_number' => $tableNumber,
            'seats' => $seats,
            'full_name' => $fullName,
            'phone_number' => $normalizedPhone,
            'date' => $date,
            'time' => $time,
            'guests' => $guests,
            'status' => 'active',
        ],
    ], 200);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendJsonResponse([
        'success' => false,
        'blocked' => false,
        'message' => 'A server error occurred while processing your booking. Please try again.',
    ], 500);
}
