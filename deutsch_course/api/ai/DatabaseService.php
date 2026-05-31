<?php
/**
 * ============================================================================
 * DEUTSCHBLITZ — DatabaseService
 * Безопасная обертка для подключения к MySQL через PDO с обработкой ошибок.
 * ============================================================================
 */

declare(strict_types=1);

namespace Deutschblitz\AI;

use PDO;
use PDOException;
use RuntimeException;

require_once __DIR__ . '/AIPipelineConfig.php';

class DatabaseService
{
    private PDO $pdo;

    public function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            AIPipelineConfig::DB_HOST,
            AIPipelineConfig::DB_NAME,
            AIPipelineConfig::DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, AIPipelineConfig::DB_USER, AIPipelineConfig::DB_PASS, $options);
        } catch (PDOException $e) {
            throw new RuntimeException('Ошибка подключения к базе данных AI-пайплайна: ' . $e->getMessage());
        }
    }

    public function getPDO(): PDO
    {
        return $this->pdo;
    }
}
