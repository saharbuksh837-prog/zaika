<?php
/**
 * ZAIKA Restaurant - Database Configuration & Rate-Limiting Helpers
 * Database: zaikaa_db
 */

declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'zaikaa_db';
const DB_USER = 'root';
const DB_PASS = '';

const RATE_LIMIT_WINDOW_SECONDS = 60;
const RATE_LIMIT_MAX_ATTEMPTS = 5;
const GENERAL_FIRST_BLOCK_SECONDS = 60;       // 1 minute
const GENERAL_REPEAT_BLOCK_SECONDS = 600;     // 10 minutes
const DUPLICATE_FIRST_BLOCK_SECONDS = 30;     // 30 seconds (phone block)
const DUPLICATE_REPEAT_BLOCK_SECONDS = 600;   // 10 minutes
const BOOKING_COOLDOWN_HOURS = 5;             // Once in 5 hours per IP + phone (unless cancelled)

function startSecureSession(): string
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

function cleanupExpiredBlocks(PDO $pdo): void
{
    // Automatically unblock any record whose timeout has elapsed,
    // preserving block_count so repeat offenders escalate to 10 minutes.
    $pdo->exec(
        "UPDATE field_login_attempt
         SET blocked_until = NULL, login_attempt = 0
         WHERE blocked_until IS NOT NULL AND blocked_until <= NOW()"
    );
}

function buildBlockMessage(bool $isDuplicatePhoneBlock, int $blockCount): string
{
    if ($isDuplicatePhoneBlock) {
        if ($blockCount <= 1) {
            return 'Too many duplicate booking attempts! You already have a table. This phone number is temporarily blocked for 30 seconds. Please try again later.';
        }
        return 'Too many duplicate booking attempts! This phone number is temporarily blocked for 10 minutes. Please try again later.';
    }

    if ($blockCount <= 1) {
        return 'Too many attempts! You are temporarily blocked from booking for 1 minute. Please try again later';
    }
    return 'Too many attempts! You are temporarily blocked from booking for 10 minutes. Please try again later';
}

/**
 * Checks whether the current IP/session (or phone number) has an active block.
 *
 * @return array{blocked: bool, remaining_seconds: int, message: string}
 */
function getActiveBlockStatus(PDO $pdo, string $ip, string $sessionId, string $normalizedPhone = ''): array
{
    cleanupExpiredBlocks($pdo);

    // 1. Check general IP / session block (phone = '')
    $stmt = $pdo->prepare(
        "SELECT id, block_count, TIMESTAMPDIFF(SECOND, NOW(), blocked_until) AS remaining_seconds
         FROM field_login_attempt
         WHERE phone = ''
           AND (ipaddress = :ip OR session_id = :sid)
           AND blocked_until IS NOT NULL
           AND blocked_until > NOW()
         ORDER BY blocked_until DESC
         LIMIT 1"
    );
    $stmt->execute([
        ':ip' => $ip,
        ':sid' => $sessionId,
    ]);
    $generalBlock = $stmt->fetch();

    if ($generalBlock && (int) $generalBlock['remaining_seconds'] > 0) {
        return [
            'blocked' => true,
            'remaining_seconds' => (int) $generalBlock['remaining_seconds'],
            'message' => buildBlockMessage(false, (int) $generalBlock['block_count']),
        ];
    }

    // 2. Check phone-specific block (if phone is supplied)
    if ($normalizedPhone !== '') {
        $stmtPhone = $pdo->prepare(
            "SELECT id, block_count, TIMESTAMPDIFF(SECOND, NOW(), blocked_until) AS remaining_seconds
             FROM field_login_attempt
             WHERE phone = :phone
               AND blocked_until IS NOT NULL
               AND blocked_until > NOW()
             ORDER BY blocked_until DESC
             LIMIT 1"
        );
        $stmtPhone->execute([':phone' => $normalizedPhone]);
        $phoneBlock = $stmtPhone->fetch();

        if ($phoneBlock && (int) $phoneBlock['remaining_seconds'] > 0) {
            return [
                'blocked' => true,
                'remaining_seconds' => (int) $phoneBlock['remaining_seconds'],
                'message' => buildBlockMessage(true, (int) $phoneBlock['block_count']),
            ];
        }
    }

    return [
        'blocked' => false,
        'remaining_seconds' => 0,
        'message' => '',
    ];
}

/**
 * Records an attempt in field_login_attempt and triggers a block when
 * 5 attempts occur within 60 seconds.
 *
 * @return array{blocked: bool, remaining_seconds: int, message: string, attempts: int}
 */
function recordBookingAttempt(
    PDO $pdo,
    string $ip,
    string $sessionId,
    string $phoneKey,
    bool $isDuplicatePhone
): array {
    cleanupExpiredBlocks($pdo);

    if ($isDuplicatePhone) {
        $select = $pdo->prepare(
            "SELECT id, login_attempt, block_count,
                    TIMESTAMPDIFF(SECOND, login_time, NOW()) AS elapsed_seconds
             FROM field_login_attempt
             WHERE phone = :phone
             ORDER BY id ASC
             LIMIT 1"
        );
        $select->execute([':phone' => $phoneKey]);
    } else {
        $select = $pdo->prepare(
            "SELECT id, login_attempt, block_count,
                    TIMESTAMPDIFF(SECOND, login_time, NOW()) AS elapsed_seconds
             FROM field_login_attempt
             WHERE phone = ''
               AND (ipaddress = :ip OR session_id = :sid)
             ORDER BY id ASC
             LIMIT 1"
        );
        $select->execute([
            ':ip' => $ip,
            ':sid' => $sessionId,
        ]);
    }

    $row = $select->fetch();

    if (!$row) {
        $insert = $pdo->prepare(
            "INSERT INTO field_login_attempt
             (phone, session_id, ipaddress, login_time, login_attempt, block_count, blocked_until)
             VALUES (:phone, :sid, :ip, NOW(), 1, 0, NULL)"
        );
        $insert->execute([
            ':phone' => $isDuplicatePhone ? $phoneKey : '',
            ':sid' => $sessionId,
            ':ip' => $ip,
        ]);

        return [
            'blocked' => false,
            'remaining_seconds' => 0,
            'message' => '',
            'attempts' => 1,
        ];
    }

    $id = (int) $row['id'];
    $elapsed = (int) $row['elapsed_seconds'];
    $currentAttempts = (int) $row['login_attempt'];
    $blockCount = (int) $row['block_count'];

    // Reset the 1-minute window if more than 60 seconds have passed or counter was reset
    if ($currentAttempts <= 0 || $elapsed >= RATE_LIMIT_WINDOW_SECONDS) {
        $newAttempts = 1;
        $upd = $pdo->prepare(
            "UPDATE field_login_attempt
             SET login_attempt = 1,
                 login_time = NOW(),
                 ipaddress = :ip,
                 session_id = :sid
             WHERE id = :id"
        );
        $upd->execute([
            ':ip' => $ip,
            ':sid' => $sessionId,
            ':id' => $id,
        ]);

        return [
            'blocked' => false,
            'remaining_seconds' => 0,
            'message' => '',
            'attempts' => $newAttempts,
        ];
    }

    $newAttempts = $currentAttempts + 1;

    if ($newAttempts >= RATE_LIMIT_MAX_ATTEMPTS) {
        $newBlockCount = $blockCount + 1;
        if ($isDuplicatePhone) {
            $blockSeconds = ($newBlockCount === 1)
                ? DUPLICATE_FIRST_BLOCK_SECONDS
                : DUPLICATE_REPEAT_BLOCK_SECONDS;
        } else {
            $blockSeconds = ($newBlockCount === 1)
                ? GENERAL_FIRST_BLOCK_SECONDS
                : GENERAL_REPEAT_BLOCK_SECONDS;
        }

        $updBlock = $pdo->prepare(
            "UPDATE field_login_attempt
             SET login_attempt = 0,
                 block_count = :bc,
                 blocked_until = DATE_ADD(NOW(), INTERVAL :sec SECOND),
                 login_time = NOW(),
                 ipaddress = :ip,
                 session_id = :sid
             WHERE id = :id"
        );
        $updBlock->bindValue(':bc', $newBlockCount, PDO::PARAM_INT);
        $updBlock->bindValue(':sec', $blockSeconds, PDO::PARAM_INT);
        $updBlock->bindValue(':ip', $ip, PDO::PARAM_STR);
        $updBlock->bindValue(':sid', $sessionId, PDO::PARAM_STR);
        $updBlock->bindValue(':id', $id, PDO::PARAM_INT);
        $updBlock->execute();

        return [
            'blocked' => true,
            'remaining_seconds' => $blockSeconds,
            'message' => buildBlockMessage($isDuplicatePhone, $newBlockCount),
            'attempts' => $newAttempts,
        ];
    }

    $updInc = $pdo->prepare(
        "UPDATE field_login_attempt
         SET login_attempt = :attempts,
             ipaddress = :ip,
             session_id = :sid
         WHERE id = :id"
    );
    $updInc->execute([
        ':attempts' => $newAttempts,
        ':ip' => $ip,
        ':sid' => $sessionId,
        ':id' => $id,
    ]);

    return [
        'blocked' => false,
        'remaining_seconds' => 0,
        'message' => '',
        'attempts' => $newAttempts,
    ];
}

function sendJsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
