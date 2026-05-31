<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['db_host'],
        $config['db_port'],
        $config['db_name'],
        $config['db_charset'],
    );

    $pdo = new PDO(
        dsn: $dsn,
        username: $config['db_user'],
        password: $config['db_pass'],
        options: [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ],
    );

    return $pdo;
}

/**
 * Execute a prepared query and return the statement.
 * Convenience wrapper for common PDO pattern.
 */
function db_query(string $sql, array $params = []): \PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Fetch a single row or null.
 */
function db_first(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row ?: null;
}

/**
 * Fetch all rows.
 */
function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

/**
 * Fetch a single scalar value.
 */
function db_value(string $sql, array $params = []): mixed
{
    return db_query($sql, $params)->fetchColumn();
}
