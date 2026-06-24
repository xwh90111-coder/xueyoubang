<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * 数据库连接类 - PDO单例模式
 *
 * 提供数据库连接、查询构建和执行的核心功能
 */
class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;
    private array $config;

    /**
     * 私有构造函数，防止外部直接实例化
     */
    private function __construct()
    {
        $this->config = require dirname(__DIR__, 2) . '/config/database.php';

        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $this->config['driver'],
            $this->config['host'],
            $this->config['port'],
            $this->config['database'],
            $this->config['charset']
        );

        try {
            // 确保 charset 始终有有效值
            $charset = $this->config['charset'] ?: 'utf8mb4';

            $this->pdo = new PDO($dsn, $this->config['username'], $this->config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE {$this->config['collation']}",
            ]);

            // 验证连接 charset 是否设置成功（防止部分环境下 SET NAMES 不生效）
            $actual = $this->pdo->query("SHOW VARIABLES LIKE 'character_set_client'")->fetch();
            if ($actual && ($actual['Value'] ?? '') !== $charset) {
                // 强制执行 SET NAMES
                $this->pdo->exec("SET NAMES {$charset} COLLATE {$this->config['collation']}");
            }
        } catch (PDOException $e) {
            throw new \RuntimeException("数据库连接失败: " . $e->getMessage());
        }
    }

    /**
     * 禁止克隆
     */
    private function __clone() {}

    /**
     * 获取数据库单例实例
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 获取PDO实例
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * 执行查询并返回所有结果
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * 执行查询并返回单行
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * 执行插入语句并返回插入ID
     */
    public function insert(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * 执行更新/删除语句并返回受影响行数
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * 开启事务
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * 提交事务
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * 回滚事务
     */
    public function rollback(): bool
    {
        return $this->pdo->rollBack();
    }

    /**
     * 在事务中执行回调
     */
    public function transaction(callable $callback)
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * 获取查询构建器实例
     */
    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }
}
