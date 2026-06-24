<?php

namespace App\Core;

/**
 * 基础模型类
 *
 * 提供Eloquent风格的数据库操作
 */
abstract class Model
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected bool $timestamps = true;

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        if (!$this->table) {
            // 自动推断表名：User → users, TaskCategory → task_categories
            $class     = (new \ReflectionClass($this))->getShortName();
            $this->table = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $class)) . 's';
        }
    }

    /**
     * 获取查询构建器
     */
    protected function query(): QueryBuilder
    {
        return $this->db->table($this->table);
    }

    /**
     * 根据主键查找
     */
    public function find(int $id): ?array
    {
        return $this->query()->where($this->primaryKey, $id)->first();
    }

    /**
     * 根据主键查找，不存在则抛出异常
     */
    public function findOrFail(int $id): array
    {
        $result = $this->find($id);
        if (!$result) {
            throw new \RuntimeException("记录不存在: {$this->table}.{$this->primaryKey}={$id}");
        }
        return $result;
    }

    /**
     * 获取所有记录
     */
    public function all(): array
    {
        return $this->query()->get();
    }

    /**
     * 创建记录
     */
    public function create(array $data): int
    {
        $data = $this->filterFillable($data);
        if ($this->timestamps) {
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
        }
        return $this->query()->insert($data);
    }

    /**
     * 更新记录
     */
    public function update(int $id, array $data): int
    {
        $data = $this->filterFillable($data);
        if ($this->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        return $this->query()->where($this->primaryKey, $id)->update($data);
    }

    /**
     * 删除记录
     */
    public function delete(int $id): int
    {
        return $this->query()->where($this->primaryKey, $id)->delete();
    }

    /**
     * 根据条件查找
     */
    public function where(string $column, $operator, $value = null): QueryBuilder
    {
        return $this->query()->where($column, $operator, $value);
    }

    /**
     * 分页查询
     */
    public function paginate(int $perPage = 20, int $page = 1): array
    {
        return $this->query()->paginate($perPage, $page);
    }

    /**
     * 计数
     */
    public function count(): int
    {
        return $this->query()->count();
    }

    /**
     * 过滤可填充字段
     */
    private function filterFillable(array $data): array
    {
        if (empty($this->fillable)) {
            return $data;
        }
        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * 获取表名
     */
    public function getTable(): string
    {
        return $this->table;
    }
}
