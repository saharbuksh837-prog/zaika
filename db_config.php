<?php
/**
 * ZAIKA Restaurant - Database Configuration, Settings & Hourly Session Management
 * Database: zaikaa_db
 */

declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'zaikaa_db';
const DB_USER = 'root';
const DB_PASS = '';

function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function getClientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $ip = trim((string) $ip);
    if ($ip === '') {
        $ip = '127.0.0.1';
    }
    return substr($ip, 0, 45);
}

function normalizePhone(string $rawPhone): string
{
    $digits = preg_replace('/\D+/', '', trim($rawPhone));
    return $digits ?? '';
}

function startPhpSession(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    return session_id();
}

/**
 * Reads restaurant reservation settings from booking_settings with safe defaults.
 *
 * @return array<string, string>
 */
function getBookingSettings(PDO $pdo): array
{
    $defaults = [
        'opening_hour' => '12:00',
        'closing_hour' => '23:00',
        'booking_duration_minutes' => '60',
        'max_party_size' => '50',
        'advance_booking_days' => '30',
        'session_expiry_minutes' => '60',
    ];

    $stmt = $pdo->query("SELECT setting_key, setting_value FROM booking_settings");
    while ($row = $stmt->fetch()) {
        $key = (string) $row['setting_key'];
        $defaults[$key] = (string) $row['setting_value'];
    }

    return $defaults;
}

/**
 * Generates configured reservation time slots between opening_hour and closing_hour.
 *
 * @param array<string, string> $settings
 * @return array<int, array{value: string, label: string}>
 */
function generateTimeSlots(array $settings): array
{
    $openStr = $settings['opening_hour'] ?? '12:00';
    $closeStr = $settings['closing_hour'] ?? '23:00';
    $stepMinutes = max(15, (int) ($settings['booking_duration_minutes'] ?? 60));

    $openParts = explode(':', $openStr);
    $closeParts = explode(':', $closeStr);
    $startTotal = ((int) ($openParts[0] ?? 12)) * 60 + ((int) ($openParts[1] ?? 0));
    $endTotal = ((int) ($closeParts[0] ?? 23)) * 60 + ((int) ($closeParts[1] ?? 0));

    $slots = [];
    for ($m = $startTotal; $m <= $endTotal; $m += $stepMinutes) {
        $h = intdiv($m, 60);
        $min = $m % 60;
        if ($h > 23) {
            break;
        }
        $value = sprintf('%02d:%02d:00', $h, $min);
        $hour12 = $h % 12;
        if ($hour12 === 0) {
            $hour12 = 12;
        }
        $ampm = $h >= 12 ? 'PM' : 'AM';
        $label = sprintf('%d:%02d %s', $hour12, $min, $ampm);

        $slots[] = [
            'value' => $value,
            'label' => $label,
        ];
    }

    return $slots;
}

/**
 * Automatically expires booking_sessions past 60 minutes (setting status = 0)
 * and creates a fresh session_id without deleting or altering any saved bookings.
 *
 * @return array{session_id: string, expires_at: string, expiry_minutes: int, renewed: bool}
 */
function ensureActiveBookingSession(PDO $pdo, string $ip): array
{
    $settings = getBookingSettings($pdo);
    $expiryMinutes = max(5, (int) ($settings['session_expiry_minutes'] ?? 60));

    // 1. Automatically mark all expired sessions inactive (never delete rows; bookings stay safe)
    $pdo->exec(
        "UPDATE booking_sessions
         SET status = 0
         WHERE status = 1 AND expires_at <= NOW()"
    );

    $currentSid = startPhpSession();
    $renewed = false;

    // 2. Check if current session_id exists in booking_sessions
    $stmt = $pdo->prepare(
        "SELECT id, session_id, expires_at, status,
                (expires_at > NOW()) AS is_valid
         FROM booking_sessions
         WHERE session_id = :sid
         LIMIT 1"
    );
    $stmt->execute([':sid' => $currentSid]);
    $row = $stmt->fetch();

    if ($row && (int) $row['status'] === 1 && (int) $row['is_valid'] === 1) {
        return [
            'session_id' => (string) $row['session_id'],
            'expires_at' => (string) $row['expires_at'],
            'expiry_minutes' => $expiryMinutes,
            'renewed' => false,
        ];
    }

    // 3. If the existing session_id already existed and expired, generate a brand-new session_id
    if ($row) {
        session_regenerate_id(true);
        $currentSid = session_id();
        $renewed = true;
    }

    // Ensure unique session_id in case of collision
    $checkDup = $pdo->prepare("SELECT id FROM booking_sessions WHERE session_id = :sid LIMIT 1");
    $checkDup->execute([':sid' => $currentSid]);
    if ($checkDup->fetch()) {
        session_regenerate_id(true);
        $currentSid = session_id();
        $renewed = true;
    }

    $ins = $pdo->prepare(
        "INSERT INTO booking_sessions (session_id, ip_address, created_at, expires_at, status)
         VALUES (:sid, :ip, NOW(), DATE_ADD(NOW(), INTERVAL :exp MINUTE), 1)"
    );
    $ins->bindValue(':sid', $currentSid, PDO::PARAM_STR);
    $ins->bindValue(':ip', $ip, PDO::PARAM_STR);
    $ins->bindValue(':exp', $expiryMinutes, PDO::PARAM_INT);
    $ins->execute();

    $expStmt = $pdo->prepare("SELECT expires_at FROM booking_sessions WHERE session_id = :sid LIMIT 1");
    $expStmt->execute([':sid' => $currentSid]);
    $expRow = $expStmt->fetch();

    return [
        'session_id' => $currentSid,
        'expires_at' => $expRow ? (string) $expRow['expires_at'] : '',
        'expiry_minutes' => $expiryMinutes,
        'renewed' => $renewed,
    ];
}

function generateUniqueBookingCode(PDO $pdo): string
{
    $datePart = date('Ymd');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $rand = strtoupper(bin2hex(random_bytes(2)));
        $code = "ZAIKA-{$datePart}-{$rand}";
        $chk = $pdo->prepare("SELECT id FROM bookings WHERE booking_code = :code LIMIT 1");
        $chk->execute([':code' => $code]);
        if (!$chk->fetch()) {
            return $code;
        }
    }
    return 'ZAIKA-' . $datePart . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function syncRestaurantTableStatus(PDO $pdo, int $tableNumber): void
{
    if ($tableNumber <= 0) {
        return;
    }
    $upd = $pdo->prepare(
        "UPDATE restaurant_tables
         SET booking_status = CASE
           WHEN EXISTS (
             SELECT 1 FROM reserved_slots
             WHERE table_number = :tnum1
               AND status = 'Reserved'
               AND booking_date >= CURDATE()
           ) THEN 'BOOKED'
           ELSE 'AVAILABLE'
         END
         WHERE table_number = :tnum2"
    );
    $upd->execute([
        ':tnum1' => $tableNumber,
        ':tnum2' => $tableNumber,
    ]);
}

function sendJsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
