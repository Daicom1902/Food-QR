<?php

namespace App\Core;

/**
 * Database Class - Singleton Pattern
 * Quản lý kết nối database cho toàn bộ ứng dụng
 */
class Database
{
    private static ?Database $instance = null;
    private \mysqli $connection;
    private array $config;

    /**
     * Private constructor để ngăn khởi tạo trực tiếp
     */
    private function __construct()
    {
        $this->config = require __DIR__ . '/../../config/database.php';
        $this->connect();
    }

    /**
     * Lấy instance duy nhất của Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Kết nối đến database
     */
    private function connect(): void
    {
        try {
            $this->connection = new \mysqli(
                $this->config['host'],
                $this->config['user'],
                $this->config['password'],
                $this->config['database']
            );

            if ($this->connection->connect_error) {
                throw new \Exception('Database connection failed: ' . $this->connection->connect_error);
            }

            // Set charset
            $this->connection->set_charset($this->config['charset']);

            // Set timezone if specified
            if (isset($this->config['timezone'])) {
                $this->connection->query("SET time_zone = '" . $this->connection->real_escape_string($this->config['timezone']) . "'");
            }
        } catch (\Exception $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Lấy connection object
     */
    public function getConnection(): \mysqli
    {
        return $this->connection;
    }

    /**
     * Execute query và trả về result
     */
    public function query(string $sql): \mysqli_result
    {
        $result = $this->connection->query($sql);
        if (!$result) {
            error_log('Query error: ' . $this->connection->error . ' | SQL: ' . $sql);
            throw new \Exception('Query failed: ' . $this->connection->error);
        }
        return $result;
    }

    /**
     * Prepare statement
     */
    public function prepare(string $sql): \mysqli_stmt
    {
        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            error_log('Prepare error: ' . $this->connection->error . ' | SQL: ' . $sql);
            throw new \Exception('Prepare failed: ' . $this->connection->error);
        }
        return $stmt;
    }

    /**
     * Escape string
     */
    public function escape(string $string): string
    {
        return $this->connection->real_escape_string($string);
    }

    /**
     * Lấy ID của bản ghi vừa insert
     */
    public function getLastInsertId(): int
    {
        return (int) $this->connection->insert_id;
    }

    /**
     * Bắt đầu transaction
     */
    public function beginTransaction(): void
    {
        $this->connection->begin_transaction();
    }

    /**
     * Commit transaction
     */
    public function commit(): void
    {
        $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback(): void
    {
        $this->connection->rollback();
    }

    /**
     * Ngăn clone object
     */
    private function __clone()
    {
    }

    /**
     * Ngăn unserialize
     */
    public function __wakeup(): void
    {
        throw new \Exception('Cannot unserialize singleton');
    }

    /**
     * Đóng kết nối khi object bị hủy
     */
    public function __destruct()
    {
        if (isset($this->connection)) {
            $this->connection->close();
        }
    }
}
