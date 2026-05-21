<?php
if (!defined('NOXARA')) { exit('No direct access'); }

/**
 * MySQLi Singleton Database Connection
 * Usage:
 *   $db = DB::getInstance();
 *   $stmt = $db->prepare("SELECT * FROM users WHERE id=?");
 *   $stmt->bind_param('i', $id);
 *   $stmt->execute();
 *   $result = $stmt->get_result();
 */

class DB
{
    private static ?mysqli $conn = null;

    public static function getInstance(): mysqli
    {
        if (self::$conn === null) {
            self::$conn = self::connect();
        }
        return self::$conn;
    }

    private static function connect(): mysqli
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            $conn->set_charset('utf8mb4');
            $conn->query("SET time_zone = '+07:00'");
            return $conn;
        } catch (Throwable $e) {
            if (APP_ENV === 'development') {
                die('DB Connection Error: ' . htmlspecialchars($e->getMessage()));
            }
            error_log('[NOXARA DB] ' . $e->getMessage());
            http_response_code(500);
            include ROOT_PATH . '/errors/500.php';
            exit;
        }
    }

    public static function close(): void
    {
        if (self::$conn !== null) {
            self::$conn->close();
            self::$conn = null;
        }
    }
}

/**
 * Helper: prepared query with auto bind.
 * @param string $sql       SQL with ? placeholders
 * @param string $types     bind_param types e.g. 'isd'
 * @param array  $params    parameter values
 * @return mysqli_stmt
 */
function db_prepare(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $db = DB::getInstance();
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('Prepare failed: ' . $db->error);
    }
    if ($types !== '' && count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }
    return $stmt;
}

function db_query(string $sql, string $types = '', array $params = []): mysqli_result|bool
{
    $stmt = db_prepare($sql, $types, $params);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result === false ? true : $result;
}

function db_fetch(string $sql, string $types = '', array $params = []): ?array
{
    $stmt = db_prepare($sql, $types, $params);
    $stmt->execute();
    $r = $stmt->get_result();
    return $r ? ($r->fetch_assoc() ?: null) : null;
}

function db_fetch_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_prepare($sql, $types, $params);
    $stmt->execute();
    $r = $stmt->get_result();
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

function db_execute(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_prepare($sql, $types, $params);
    $ok = $stmt->execute();
    return [
        'ok'           => $ok,
        'affected'     => $stmt->affected_rows,
        'insert_id'    => $stmt->insert_id,
    ];
}
