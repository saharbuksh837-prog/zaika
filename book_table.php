<?php
/**
 * ZAIKA Restaurant - Secure Table Booking & Food Pre-Order Backend Endpoint
 * Connected directly to zaika2_db: restaurant_tables, table_options, menu_items,
 * booking_sessions, bookings, reserved_slots, booking_food_items, booking_settings,
 * table_booking_attempts.
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse([
        'success' => false,
        'message' => 'Invalid request method. Please submit the booking form.',
    ], 405);
}

$ip = getClientIp();

$customerName = trim((string) ($_POST['customer_name'] ?? ''));
$rawPhone = trim((string) ($_POST['phone'] ?? ''));
$normalizedPhone = normalizePhone($rawPhone);
$bookingDate = trim((string) ($_POST['booking_date'] ?? ''));
$bookingTimeRaw = trim((string) ($_POST['booking_time'] ?? ''));
$tableNumber = isset($_POST['table_number']) ? (int) $_POST['table_number'] : 0;
$tableOptionId = isset($_POST['table_option_id']) ? (int) $_POST['table_option_id'] : 0;
$customPersonsRaw = trim((string) ($_POST['custom_persons'] ?? ''));
$foodItemsJson = trim((string) ($_POST['food_items'] ?? '[]'));

try {
    $pdo = getDbConnection();

    // 0. Automatically release any expired table reservations (BOOKED -> AVAILABLE)
    releaseExpiredReservations($pdo);

    // 1. Hourly session management (auto-expires >60m sessions; NEVER resets bookings or IP restrictions)
    $sessionInfo = ensureActiveBookingSession($pdo, $ip);
    $activeSessionId = $sessionInfo['session_id'];

    // 1b. Backend IP block check from table_booking_attempts (persists across session expiry)
    $ipBlock = checkIpBookingBlock($pdo, $ip);
    if ($ipBlock['blocked']) {
        sendJsonResponse([
            'success' => false,
            'blocked' => true,
            'duplicate_ip' => ($ipBlock['reason'] === 'duplicate_ip'),
            'remaining_seconds' => $ipBlock['remaining_seconds'],
            'alert_message' => $ipBlock['message'],
            'message' => $ipBlock['message'],
        ], 429);
    }

    // 1c. Backend rate limit (> 5 booking attempts within 1 minute -> 1-minute IP block)
    $attemptCheck = recordTableBookingAttempt($pdo, $ip, null);
    if ($attemptCheck['blocked']) {
        sendJsonResponse([
            'success' => false,
            'blocked' => true,
            'remaining_seconds' => $attemptCheck['remaining_seconds'],
            'alert_message' => $attemptCheck['message'],
            'message' => $attemptCheck['message'],
        ], 429);
    }

    // 1d. Allow only ONE confirmed booking per IP address; block IP for 1 minute on duplicate try
    $preIpCheck = $pdo->prepare(
        "SELECT id, booking_code
         FROM bookings
         WHERE ip_address = :ip
           AND status = 'Confirmed'
         LIMIT 1"
    );
    $preIpCheck->execute([':ip' => $ip]);
    $preExistingIp = $preIpCheck->fetch();
    if ($preExistingIp) {
        blockIpForDuplicateBooking($pdo, $ip, (int) $preExistingIp['id']);
        sendJsonResponse([
            'success' => false,
            'blocked' => true,
            'duplicate_ip' => true,
            'remaining_seconds' => 60,
            'existing_booking_code' => (string) $preExistingIp['booking_code'],
            'alert_message' => 'You have already booked a table. Please try again later.',
            'message' => 'You have already booked a table. Please try again later.',
        ], 409);
    }

    // 2. Load settings from booking_settings
    $settings = getBookingSettings($pdo);
    $maxPartySize = max(1, (int) ($settings['max_party_size'] ?? 50));
    $advanceDays = max(1, (int) ($settings['advance_booking_days'] ?? 30));
    $durationMinutes = max(15, (int) ($settings['booking_duration_minutes'] ?? 60));
    $validSlots = generateTimeSlots($settings);
    $validTimeValues = array_column($validSlots, 'value');

    // 3. Validate customer full name & phone number
    if ($customerName === '' || mb_strlen($customerName) < 2 || mb_strlen($customerName) > 150) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please enter your full name (2 to 150 characters).',
        ], 400);
    }

    if ($normalizedPhone === '' || strlen($normalizedPhone) < 7 || strlen($normalizedPhone) > 15) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please enter a valid phone number (7 to 15 digits).',
        ], 400);
    }

    // 4. Validate booking date
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please select a valid booking date.',
        ], 400);
    }

    $dateBoundsStmt = $pdo->prepare(
        "SELECT CURDATE() AS today, DATE_ADD(CURDATE(), INTERVAL :days DAY) AS max_date"
    );
    $dateBoundsStmt->bindValue(':days', $advanceDays, PDO::PARAM_INT);
    $dateBoundsStmt->execute();
    $bounds = $dateBoundsStmt->fetch();
    $todayStr = $bounds ? (string) $bounds['today'] : date('Y-m-d');
    $maxDateStr = $bounds ? (string) $bounds['max_date'] : date('Y-m-d', strtotime("+{$advanceDays} days"));

    if ($bookingDate < $todayStr) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Booking date cannot be in the past.',
        ], 400);
    }

    if ($bookingDate > $maxDateStr) {
        sendJsonResponse([
            'success' => false,
            'message' => "Bookings can only be made up to {$advanceDays} days in advance.",
        ], 400);
    }

    // 5. Validate booking time
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $bookingTimeRaw)) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please select a valid booking time slot.',
        ], 400);
    }

    $bookingTime = strlen($bookingTimeRaw) === 5 ? ($bookingTimeRaw . ':00') : $bookingTimeRaw;
    if (!in_array($bookingTime, $validTimeValues, true)) {
        sendJsonResponse([
            'success' => false,
            'message' => "Please select an available time slot between {$settings['opening_hour']} and {$settings['closing_hour']}.",
        ], 400);
    }

    // 5b. Prevent booking an already-passed time slot for today (which would immediately expire)
    $pastSlotStmt = $pdo->prepare(
        "SELECT (DATE_ADD(TIMESTAMP(:bdate, :btime), INTERVAL :dur MINUTE) <= NOW()) AS is_expired"
    );
    $pastSlotStmt->bindValue(':bdate', $bookingDate, PDO::PARAM_STR);
    $pastSlotStmt->bindValue(':btime', $bookingTime, PDO::PARAM_STR);
    $pastSlotStmt->bindValue(':dur', $durationMinutes, PDO::PARAM_INT);
    $pastSlotStmt->execute();
    $pastSlotRow = $pastSlotStmt->fetch();
    if ($pastSlotRow && (int) $pastSlotRow['is_expired'] === 1) {
        sendJsonResponse([
            'success' => false,
            'message' => 'This time slot has already passed. Please select an upcoming time or another date.',
        ], 400);
    }

    // 6. Validate individual table directly against restaurant_tables
    if ($tableNumber < 1 || $tableNumber > 10) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Please select an available table (Table 1 to Table 10).',
        ], 400);
    }

    $tblStmt = $pdo->prepare(
        "SELECT id, table_number, seating_capacity, zone
         FROM restaurant_tables
         WHERE table_number = :num AND status = 1
         LIMIT 1"
    );
    $tblStmt->execute([':num' => $tableNumber]);
    $selectedTable = $tblStmt->fetch();

    if (!$selectedTable) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Selected restaurant table is invalid or inactive.',
        ], 404);
    }

    $restaurantTableId = (int) $selectedTable['id'];
    $tableCapacity = (int) $selectedTable['seating_capacity'];

    // 7. Validate table_option_id (auto-match by capacity among non-custom options if omitted)
    if ($tableOptionId <= 0) {
        $mapOpt = $pdo->prepare(
            "SELECT id FROM table_options WHERE status = 1 AND is_custom = 0 AND seats >= :seats ORDER BY seats ASC, id ASC LIMIT 1"
        );
        $mapOpt->execute([':seats' => $tableCapacity]);
        $mapped = $mapOpt->fetch();
        $tableOptionId = $mapped ? (int) $mapped['id'] : 1;
    }

    $optStmt = $pdo->prepare(
        "SELECT id, table_name, seats, table_count, is_custom, status
         FROM table_options
         WHERE id = :id AND status = 1
         LIMIT 1"
    );
    $optStmt->execute([':id' => $tableOptionId]);
    $tableOption = $optStmt->fetch();

    if (!$tableOption) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Selected table category is invalid.',
        ], 400);
    }

    $isCustom = ((int) $tableOption['is_custom']) === 1;
    $customPersons = null;
    if ($isCustom) {
        if ($customPersonsRaw === '' || !ctype_digit($customPersonsRaw) || (int) $customPersonsRaw < 1 || (int) $customPersonsRaw > $maxPartySize) {
            sendJsonResponse([
                'success' => false,
                'message' => "Please enter the number of persons for Customize for Party (1 to {$maxPartySize}).",
            ], 400);
        }
        $customPersons = (int) $customPersonsRaw;
    }

    // 8. Validate optional food items directly against menu_items table in zaika2_db
    $validatedFoodItems = [];
    $foodTotal = 0.0;

    if ($foodItemsJson !== '' && $foodItemsJson !== '[]') {
        $decoded = json_decode($foodItemsJson, true);
        if (!is_array($decoded)) {
            sendJsonResponse([
                'success' => false,
                'message' => 'Invalid food menu selection payload.',
            ], 400);
        }

        $qtyById = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $itemId = isset($entry['id']) ? (int) $entry['id'] : 0;
            $qty = isset($entry['quantity']) ? (int) $entry['quantity'] : 0;
            if ($itemId <= 0 || $qty <= 0) {
                continue;
            }
            $qtyById[$itemId] = min(20, ($qtyById[$itemId] ?? 0) + $qty);
        }

        if (!empty($qtyById)) {
            $ids = array_keys($qtyById);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $menuStmt = $pdo->prepare(
                "SELECT id, name, category, price
                 FROM menu_items
                 WHERE is_available = 1 AND id IN ({$placeholders})"
            );
            $menuStmt->execute($ids);
            $dbMenuById = [];
            foreach ($menuStmt->fetchAll() as $row) {
                $dbMenuById[(int) $row['id']] = $row;
            }

            foreach ($qtyById as $itemId => $qty) {
                if (!isset($dbMenuById[$itemId])) {
                    sendJsonResponse([
                        'success' => false,
                        'message' => 'One of the selected menu items is currently unavailable.',
                    ], 400);
                }
                $row = $dbMenuById[$itemId];
                $unitPrice = (float) $row['price'];
                $subtotal = $unitPrice * $qty;
                $foodTotal += $subtotal;
                $validatedFoodItems[] = [
                    'menu_item_id' => $itemId,
                    'item_name' => (string) $row['name'],
                    'category' => (string) $row['category'],
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                    'line_total' => $subtotal,
                ];
            }
        }
    }

    // 9. Atomic transaction: verify IP address & overlapping table slot before saving
    $pdo->beginTransaction();

    // 9a. Re-verify inside transaction: allow only one confirmed booking per IP address
    $ipCheck = $pdo->prepare(
        "SELECT id, booking_code, booking_date, booking_time
         FROM bookings
         WHERE ip_address = :ip
           AND status = 'Confirmed'
         LIMIT 1
         FOR UPDATE"
    );
    $ipCheck->execute([':ip' => $ip]);
    $existingIp = $ipCheck->fetch();

    if ($existingIp) {
        $pdo->rollBack();
        blockIpForDuplicateBooking($pdo, $ip, (int) $existingIp['id']);
        sendJsonResponse([
            'success' => false,
            'blocked' => true,
            'duplicate_ip' => true,
            'remaining_seconds' => 60,
            'existing_booking_code' => (string) $existingIp['booking_code'],
            'alert_message' => 'You have already booked a table. Please try again later.',
            'message' => 'You have already booked a table. Please try again later.',
        ], 409);
    }

    // 9a-2. Lock the target restaurant_tables row to serialize concurrent bookings for this table
    $lockTbl = $pdo->prepare(
        "SELECT id FROM restaurant_tables WHERE table_number = :tnum AND status = 1 FOR UPDATE"
    );
    $lockTbl->execute([':tnum' => $tableNumber]);
    if (!$lockTbl->fetch()) {
        $pdo->rollBack();
        sendJsonResponse([
            'success' => false,
            'message' => 'Selected restaurant table is invalid or inactive.',
        ], 404);
    }

    // 9b. Block already reserved table for same or overlapping non-expired time window
    $slotCheck = $pdo->prepare(
        "SELECT rs.id, rs.booking_time
         FROM reserved_slots rs
         INNER JOIN bookings b ON b.id = rs.booking_id
         WHERE rs.table_number = :tnum
           AND rs.booking_date = :bdate
           AND rs.status = 'Reserved'
           AND b.status = 'Confirmed'
           AND DATE_ADD(TIMESTAMP(rs.booking_date, rs.booking_time), INTERVAL :dur1 MINUTE) > NOW()
           AND ABS(TIMESTAMPDIFF(MINUTE, TIMESTAMP(rs.booking_date, rs.booking_time), TIMESTAMP(:bdate2, :btime))) < :dur2
         LIMIT 1
         FOR UPDATE"
    );
    $slotCheck->bindValue(':tnum', $tableNumber, PDO::PARAM_INT);
    $slotCheck->bindValue(':bdate', $bookingDate, PDO::PARAM_STR);
    $slotCheck->bindValue(':dur1', $durationMinutes, PDO::PARAM_INT);
    $slotCheck->bindValue(':bdate2', $bookingDate, PDO::PARAM_STR);
    $slotCheck->bindValue(':btime', $bookingTime, PDO::PARAM_STR);
    $slotCheck->bindValue(':dur2', $durationMinutes, PDO::PARAM_INT);
    $slotCheck->execute();

    if ($slotCheck->fetch()) {
        $pdo->rollBack();
        sendJsonResponse([
            'success' => false,
            'slot_unavailable' => true,
            'message' => 'Please select another date or time for booking this table.',
        ], 409);
    }

    // 9c. Insert into bookings
    $bookingCode = generateUniqueBookingCode($pdo);
    $insBooking = $pdo->prepare(
        "INSERT INTO bookings
         (booking_code, customer_name, phone, ip_address, table_option_id, restaurant_table_id, table_number, custom_persons, booking_date, booking_time, food_total, status, session_id, created_at, updated_at)
         VALUES
         (:code, :name, :phone, :ip, :tid, :rtid, :tnum, :custom_persons, :bdate, :btime, :food_total, 'Confirmed', :sid, NOW(), NOW())"
    );
    $insBooking->bindValue(':code', $bookingCode, PDO::PARAM_STR);
    $insBooking->bindValue(':name', $customerName, PDO::PARAM_STR);
    $insBooking->bindValue(':phone', $normalizedPhone, PDO::PARAM_STR);
    $insBooking->bindValue(':ip', $ip, PDO::PARAM_STR);
    $insBooking->bindValue(':tid', $tableOptionId, PDO::PARAM_INT);
    $insBooking->bindValue(':rtid', $restaurantTableId, PDO::PARAM_INT);
    $insBooking->bindValue(':tnum', $tableNumber, PDO::PARAM_INT);
    if ($customPersons === null) {
        $insBooking->bindValue(':custom_persons', null, PDO::PARAM_NULL);
    } else {
        $insBooking->bindValue(':custom_persons', $customPersons, PDO::PARAM_INT);
    }
    $insBooking->bindValue(':bdate', $bookingDate, PDO::PARAM_STR);
    $insBooking->bindValue(':btime', $bookingTime, PDO::PARAM_STR);
    $insBooking->bindValue(':food_total', number_format($foodTotal, 2, '.', ''), PDO::PARAM_STR);
    $insBooking->bindValue(':sid', $activeSessionId, PDO::PARAM_STR);
    $insBooking->execute();

    $bookingId = (int) $pdo->lastInsertId();

    // 9d. Insert into reserved_slots (linked to bookings, table_options, and restaurant_tables)
    $insSlot = $pdo->prepare(
        "INSERT INTO reserved_slots
         (booking_id, booking_date, booking_time, table_option_id, restaurant_table_id, table_number, reserved_count, status, created_at)
         VALUES
         (:bid, :bdate, :btime, :tid, :rtid, :tnum, :rcount, 'Reserved', NOW())"
    );
    $insSlot->execute([
        ':bid' => $bookingId,
        ':bdate' => $bookingDate,
        ':btime' => $bookingTime,
        ':tid' => $tableOptionId,
        ':rtid' => $restaurantTableId,
        ':tnum' => $tableNumber,
        ':rcount' => (int) $tableOption['table_count'],
    ]);

    // 9d-2. Sync restaurant_tables.booking_status -> BOOKED & link booking_id to table_booking_attempts
    syncRestaurantTableStatus($pdo, $tableNumber);
    linkBookingToAttempt($pdo, $ip, $bookingId);

    // 9e. Insert selected food items into booking_food_items (linked to bookings and menu_items)
    if (!empty($validatedFoodItems)) {
        $insFood = $pdo->prepare(
            "INSERT INTO booking_food_items
             (booking_id, menu_item_id, item_name, category, unit_price, quantity, subtotal, created_at)
             VALUES
             (:bid, :mid, :name, :cat, :price, :qty, :subtotal, NOW())"
        );
        foreach ($validatedFoodItems as $fi) {
            $insFood->execute([
                ':bid' => $bookingId,
                ':mid' => $fi['menu_item_id'],
                ':name' => $fi['item_name'],
                ':cat' => $fi['category'],
                ':price' => number_format($fi['unit_price'], 2, '.', ''),
                ':qty' => $fi['quantity'],
                ':subtotal' => number_format($fi['subtotal'], 2, '.', ''),
            ]);
        }
    }

    $nowRow = $pdo->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s') AS created_at")->fetch();
    $createdAt = $nowRow ? (string) $nowRow['created_at'] : date('Y-m-d H:i:s');

    $pdo->commit();

    sendJsonResponse([
        'success' => true,
        'message' => 'Thank you for booking! Please save or print your confirmation.',
        'booking' => [
            'id' => $bookingId,
            'booking_code' => $bookingCode,
            'customer_name' => $customerName,
            'phone' => $normalizedPhone,
            'restaurant_table_id' => $restaurantTableId,
            'table_number' => $tableNumber,
            'table_seats' => $tableCapacity,
            'table_zone' => (string) $selectedTable['zone'],
            'table_option_id' => $tableOptionId,
            'table_option_name' => (string) $tableOption['table_name'],
            'custom_persons' => $customPersons,
            'booking_date' => $bookingDate,
            'booking_time' => $bookingTime,
            'food_items' => $validatedFoodItems,
            'food_total' => $foodTotal,
            'status' => 'Confirmed',
            'created_at' => $createdAt,
        ],
    ], 200);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        sendJsonResponse([
            'success' => false,
            'slot_unavailable' => true,
            'message' => 'Please select another date or time for booking this table.',
        ], 409);
    }
    sendJsonResponse([
        'success' => false,
        'message' => 'A database error occurred while saving your booking. Please try again.',
    ], 500);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    sendJsonResponse([
        'success' => false,
        'message' => 'A server error occurred while processing your booking. Please try again.',
    ], 500);
}
