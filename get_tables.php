<?php
/**
 * ZAIKA Restaurant - Fetch Tables & Current Rate-Limit Block Status
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

$sessionId = startSecureSession();
$ip = getClientIp();

try {
    $pdo = getDbConnection();

    // Auto-unblock expired blocks and check general IP/session block status
    $rateLimit = getActiveBlockStatus($pdo, $ip, $sessionId);

    $stmt = $pdo->query(
        "SELECT id, table_number, seats, status
         FROM tables
         ORDER BY table_number ASC"
    );
    $tables = $stmt->fetchAll();

    sendJsonResponse([
        'success' => true,
        'tables' => $tables,
        'rate_limit' => $rateLimit,
    ]);
} catch (Throwable $e) {
    sendJsonResponse([
        'success' => false,
        'message' => 'Unable to load tables right now. Please try again later.',
        'tables' => [],
        'rate_limit' => [
            'blocked' => false,
            'remaining_seconds' => 0,
            'message' => '',
        ],
    ], 500);
}
