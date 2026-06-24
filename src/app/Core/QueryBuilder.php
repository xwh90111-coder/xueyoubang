<?php

namespace App\Core;

/**
 * 轻量级查询构建器
 *
 * 提供链式调用的SQL查询构建能力
 */
class QueryBuilder
{
    private Database $db;
    private string $table;
    private string $type = 'select';
    private array $selects = ['*'];
    private array $wheres = [];
    private array $params = [];
    private array $orderBy = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private array $joins = [];
    private ?string $groupBy = null;

    public function __construct(Database $db, string $table)
    {
        $this->db = $db;
        $this->table = $table;
    }

    /**
     * 设置查询字段
     */
    public function select(string ...$columns): self
    {
        $this->selects = $columns;
        return $this;
    }

    /**
     * 添加WHERE条件（AND）
     */
    public function where(string $column, string $operator, $value = null): self
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $paramKey = ':' . str_replace('.', '_', $column) . '_' . count($this->params);
        $this->wheres[] = [
            'type'      => 'AND',
            'condition' => "`{$column}` {$operator} {$paramKey}",
        ];
        $this->params[$paramKey] = $value;
        return $this;
    }

    /**
     * 添加OR WHERE条件
     */
    public function orWhere(string $column, string $operator, $value = null): self
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $paramKey = ':' . str_replace('.', '_', $column) . '_' . count($this->params);
        $this->wheres[] = [
            'type'      => 'OR',
            'condition' => "`{$column}` {$operator} {$paramKey}",
        ];
        $this->params[$paramKey] = $value;
        return $this;
    }

    /**
     * WHERE IN 条件
     */
    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            $this->wheres[] = ['type' => 'AND', 'condition' => '1=0'];
            return $this;
        }

        $placeholders = [];
        foreach ($values as $i => $value) {
            $key = ':' . str_replace('.', '_', $column) . '_in_' . $i;
            $placeholders[] = $key;
            $this->params[$key] = $value;
        }
        $this->wheres[] = [
            'type'      => 'AND',
            'condition' => "`{$column}` IN (" . implode(', ', $placeholders) . ")",
        ];
        return $this;
    }

    /**
     * WHERE NULL 条件
     */
    public function whereNull(string $column): self
    {
        $this->wheres[] = ['type' => 'AND', 'condition' => "`{$column}` IS NULL"];
        return $this;
    }

    /**
     * WHERE NOT NULL 条件
     */
    public function whereNotNull(string $column): self
    {
        $this->wheres[] = ['type' => 'AND', 'condition' => "`{$column}` IS NOT NULL"];
        return $this;
    }

    /**
     * 添加LIKE条件
     */
    public function whereLike(string $column, string $value): self
    {
        $paramKey = ':' . str_replace('.', '_', $column) . '_like_' . count($this->params);
        $this->wheres[] = [
            'type'      => 'AND',
            'condition' => "`{$column}` LIKE {$paramKey}",
        ];
        $this->params[$paramKey] = '%' . $value . '%';
        return $this;
    }

    /**
     * LEFT JOIN
     */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        $this->joins[] = "LEFT JOIN `{$table}` ON `{$first}` {$operator} `{$second}`";
        return $this;
    }

    /**
     * INNER JOIN
     */
    public function innerJoin(string $table, string $first, string $operator, string $second): self
    {
        $this->joins[] = "INNER JOIN `{$table}` ON `{$first}` {$operator} `{$second}`";
        return $this;
    }

    /**
     * 排序
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy[] = "`{$column}` " . strtoupper($direction);
        return $this;
    }

    /**
     * 分组
     */
    public function groupBy(string $column): self
    {
        $this->groupBy = $column;
        return $this;
    }

    /**
     * 限制数量
     */
    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    /**
     * 偏移量
     */
    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    /**
     * 构建SQL语句
     */
    public function toSql(): string
    {
        $sql = '';

        if ($this->type === 'select') {
            $sql = 'SELECT ' . implode(', ', $this->selects) . ' FROM `' . $this->table . '`';
        } elseif ($this->type === 'insert') {
            $sql = 'INSERT INTO `' . $this->table . '`';
        } elseif ($this->type === 'update') {
            $sql = 'UPDATE `' . $this->table . '`';
        } elseif ($this->type === 'delete') {
            $sql = 'DELETE FROM `' . $this->table . '`';
        }

        // JOIN
        foreach ($this->joins as $join) {
            $sql .= ' ' . $join;
        }

        // WHERE
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ';
            foreach ($this->wheres as $i => $where) {
                if ($i > 0) {
                    $sql .= ' ' . $where['type'] . ' ';
                }
                $sql .= $where['condition'];
            }
        }

        // GROUP BY
        if ($this->groupBy) {
            $sql .= ' GROUP BY `' . $this->groupBy . '`';
        }

        // ORDER BY
        if (!empty($this->orderBy)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }

        // LIMIT / OFFSET
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }

        return $sql;
    }

    /**
     * 获取所有结果
     */
    public function get(): array
    {
        return $this->db->query($this->toSql(), $this->params);
    }

    /**
     * 获取单行结果
     */
    public function first(): ?array
    {
        $this->limit(1);
        $result = $this->get();
        return $result[0] ?? null;
    }

    /**
     * 根据主键ID查找记录（快捷方法）
     */
    public function find(mixed $id): ?array
    {
        if ($id === null || $id === '' || (is_int($id) && $id <= 0)) {
            return null;
        }
        return $this->where('id', (int) $id)->first();
    }

    /**
     * 获取记录数
     */
    public function count(): int
    {
        $this->selects = ['COUNT(*) as count'];
        $result = $this->first();
        return (int) ($result['count'] ?? 0);
    }

    /**
     * 检查是否存在
     */
    public function exists(): bool
    {
        return $this->count() > 0;
    }

    /**
     * 获取某一列的值
     */
    public function pluck(string $column): array
    {
        $this->selects = [$column];
        $results = $this->get();
        return array_column($results, $column);
    }

    /**
     * 求和
     */
    public function sum(string $column): int
    {
        $this->selects = ["SUM(`{$column}`) as total"];
        $result = $this->first();
        return (int) ($result['total'] ?? 0);
    }

    /**
     * 插入数据
     */
    public function insert(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = [];
        $params = [];

        foreach ($data as $column => $value) {
            $key = ':insert_' . $column;
            $placeholders[] = $key;
            $params[$key] = $value;
        }

        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $this->table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );

        return $this->db->insert($sql, $params);
    }

    /**
     * 更新数据
     */
    public function update(array $data): int
    {
        $sets = [];
        $params = $this->params;

        foreach ($data as $column => $value) {
            $key = ':update_' . $column;
            $sets[] = "`{$column}` = {$key}";
            $params[$key] = $value;
        }

        $sql = 'UPDATE `' . $this->table . '` SET ' . implode(', ', $sets);
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ';
            foreach ($this->wheres as $i => $where) {
                if ($i > 0) $sql .= ' ' . $where['type'] . ' ';
                $sql .= $where['condition'];
            }
        }

        return $this->db->execute($sql, $params);
    }

    /**
     * 删除数据
     */
    public function delete(): int
    {
        $sql = 'DELETE FROM `' . $this->table . '`';
        if (!empty($this->wheres)) {
            $sql .= ' WHERE ';
            foreach ($this->wheres as $i => $where) {
                if ($i > 0) $sql .= ' ' . $where['type'] . ' ';
                $sql .= $where['condition'];
            }
        }

        return $this->db->execute($sql, $this->params);
    }

    /**
     * 分页查询
     */
    public function paginate(int $perPage = 20, int $page = 1): array
    {
        // 保存当前查询状态（count() 会污染 selects）
        $savedSelects = $this->selects;
        $savedLimit   = $this->limit;
        $savedOffset  = $this->offset;

        $total = $this->count();

        // 恢复查询状态
        $this->selects = $savedSelects;
        $this->limit   = $savedLimit;
        $this->offset  = $savedOffset;

        $offset = ($page - 1) * $perPage;
        $this->limit($perPage)->offset($offset);

        return [
            'data'         => $this->get(),
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => max(1, (int) ceil($total / $perPage)),
        ];
    }
}
