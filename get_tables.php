<?php
/**
 * ZAIKA Restaurant - Fetch restaurant_tables (10 tables), table_options (8),
 * menu_items (24 items across 8 categories), reserved_slots, booking_settings & hourly session
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

$ip = getClientIp();

try {
    $pdo = getDbConnection();

    // Automatically release expired table reservations (BOOKED -> AVAILABLE)
    releaseExpiredReservations($pdo);

    // Automatically expire >60m sessions and ensure an active session record
    $sessionInfo = ensureActiveBookingSession($pdo, $ip);
    $settings = getBookingSettings($pdo);
    $timeSlots = generateTimeSlots($settings);
    $durationMinutes = max(15, (int) ($settings['booking_duration_minutes'] ?? 60));

    $advanceDays = max(1, (int) ($settings['advance_booking_days'] ?? 30));
    $dateStmt = $pdo->prepare(
        "SELECT CURDATE() AS today, DATE_ADD(CURDATE(), INTERVAL :days DAY) AS max_date"
    );
    $dateStmt->bindValue(':days', $advanceDays, PDO::PARAM_INT);
    $dateStmt->execute();
    $dateBounds = $dateStmt->fetch() ?: [
        'today' => date('Y-m-d'),
        'max_date' => date('Y-m-d', strtotime("+{$advanceDays} days")),
    ];

    // Fetch all 10 active individual tables directly from restaurant_tables
    $tblStmt = $pdo->query(
        "SELECT id, table_number, seating_capacity AS seats, zone, status, booking_status
         FROM restaurant_tables
         WHERE status = 1
         ORDER BY table_number ASC"
    );
    $tables = [];
    foreach ($tblStmt->fetchAll() as $t) {
        $tables[] = [
            'id' => (int) $t['id'],
            'table_number' => (int) $t['table_number'],
            'seats' => (int) $t['seats'],
            'zone' => (string) $t['zone'],
            'status' => (int) $t['status'],
            'booking_status' => (string) ($t['booking_status'] ?? 'AVAILABLE'),
        ];
    }

    // Fetch all 8 active table_options
    $optStmt = $pdo->query(
        "SELECT id, table_name, seats, table_count, is_custom, status
         FROM table_options
         WHERE status = 1
         ORDER BY id ASC"
    );
    $tableOptions = $optStmt->fetchAll();

    // Fetch all available food items directly from menu_items
    $menuStmt = $pdo->query(
        "SELECT id, name, description, image, category, price, is_available
         FROM menu_items
         WHERE is_available = 1
         ORDER BY id ASC"
    );
    $menuItems = [];
    foreach ($menuStmt->fetchAll() as $m) {
        $menuItems[] = [
            'id' => (int) $m['id'],
            'name' => (string) $m['name'],
            'description' => (string) $m['description'],
            'image' => (string) $m['image'],
            'category' => (string) $m['category'],
            'price' => (float) $m['price'],
            'is_available' => (int) $m['is_available'],
        ];
    }

    // Fetch all active non-expired reserved slots
    $slotStmt = $pdo->prepare(
        "SELECT rs.id, rs.booking_id, rs.booking_date, rs.booking_time,
                rs.table_option_id, rs.restaurant_table_id, rs.table_number,
                rs.reserved_count, rs.status,
                t.table_name
         FROM reserved_slots rs
         INNER JOIN table_options t ON t.id = rs.table_option_id
         WHERE rs.status = 'Reserved'
           AND DATE_ADD(TIMESTAMP(rs.booking_date, rs.booking_time), INTERVAL :dur MINUTE) > NOW()
         ORDER BY rs.booking_date ASC, rs.booking_time ASC"
    );
    $slotStmt->bindValue(':dur', $durationMinutes, PDO::PARAM_INT);
    $slotStmt->execute();
    $reservedSlots = $slotStmt->fetchAll();

    // Check if this IP address already has an active Confirmed booking
    $ipStmt = $pdo->prepare(
        "SELECT booking_code, booking_date, booking_time, table_number, status
         FROM bookings
         WHERE ip_address = :ip
           AND status = 'Confirmed'
         ORDER BY id DESC
         LIMIT 1"
    );
    $ipStmt->execute([':ip' => $ip]);
    $existingIpBooking = $ipStmt->fetch();

    sendJsonResponse([
        'success' => true,
        'tables' => $tables,
        'table_options' => $tableOptions,
        'reserved_slots' => $reservedSlots,
        'time_slots' => $timeSlots,
        'menu_items' => $menuItems,
        'settings' => [
            'opening_hour' => $settings['opening_hour'],
            'closing_hour' => $settings['closing_hour'],
            'booking_duration_minutes' => (int) $settings['booking_duration_minutes'],
            'max_party_size' => (int) $settings['max_party_size'],
            'advance_booking_days' => $advanceDays,
            'session_expiry_minutes' => (int) $settings['session_expiry_minutes'],
            'today' => (string) $dateBounds['today'],
            'max_date' => (string) $dateBounds['max_date'],
        ],
        'session' => [
            'expires_at' => $sessionInfo['expires_at'],
            'expiry_minutes' => $sessionInfo['expiry_minutes'],
            'renewed' => $sessionInfo['renewed'],
        ],
        'ip_already_booked' => $existingIpBooking ? true : false,
        'existing_booking' => $existingIpBooking ?: null,
    ]);
} catch (Throwable $e) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Unable to load reservation data right now.',
        'tables' => [],
        'table_options' => [],
        'reserved_slots' => [],
        'time_slots' => [],
        'menu_items' => [],
    ], 500);
}
