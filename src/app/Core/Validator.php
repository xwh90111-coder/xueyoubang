<?php

namespace App\Core;

/**
 * 表单验证器
 *
 * 支持规则：required, min, max, between, numeric, email, string, in, regex, confirmed
 */
class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];
    private array $messages = [
        'required'  => ':attribute 不能为空',
        'min'       => ':attribute 长度不能小于 :min 位',
        'max'       => ':attribute 长度不能大于 :max 位',
        'between'   => ':attribute 必须在 :min 到 :max 位之间',
        'numeric'   => ':attribute 必须是数字',
        'email'     => ':attribute 格式不正确',
        'string'    => ':attribute 必须是字符串',
        'in'        => ':attribute 的值不在允许范围内',
        'regex'     => ':attribute 格式不正确',
        'confirmed' => ':attribute 两次输入不一致',
        'unique'    => ':attribute 已被使用',
        'exists'    => ':attribute 不存在',
    ];

    private array $attributes = [];

    public function __construct(array $data, array $rules, array $messages = [], array $attributes = [])
    {
        $this->data       = $data;
        $this->rules      = $rules;
        $this->messages   = array_merge($this->messages, $messages);
        $this->attributes = $attributes;
    }

    /**
     * 执行验证
     */
    public function validate(): array
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        if (!empty($this->errors)) {
            throw new ValidationException($this->errors);
        }

        return $this->getValidatedData();
    }

    /**
     * 是否验证通过
     */
    public function passes(): bool
    {
        try {
            $this->validate();
            return true;
        } catch (ValidationException $e) {
            return false;
        }
    }

    /**
     * 获取错误信息
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * 获取第一个错误
     */
    public function firstError(): ?string
    {
        foreach ($this->errors as $field => $messages) {
            return $messages[0] ?? null;
        }
        return null;
    }

    /**
     * 应用单条验证规则
     */
    private function applyRule(string $field, mixed $value, string $rule): void
    {
        // 解析规则参数
        $params = [];
        if (str_contains($rule, ':')) {
            [$rule, $paramStr] = explode(':', $rule, 2);
            $params = explode(',', $paramStr);
        }

        $method = 'rule' . ucfirst($rule);
        if (method_exists($this, $method)) {
            $this->$method($field, $value, $params);
        }
    }

    /**
     * 获取合法数据
     */
    private function getValidatedData(): array
    {
        $validated = [];
        foreach ($this->rules as $field => $ruleString) {
            if (array_key_exists($field, $this->data)) {
                $validated[$field] = $this->data[$field];
            }
        }
        return $validated;
    }

    // ─── 验证规则方法 ────────────────────────────────────────

    private function ruleRequired(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            $this->addError($field, 'required');
        }
    }

    private function ruleMin(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        $min = (int) ($params[0] ?? 0);
        if (mb_strlen((string) $value) < $min) {
            $this->addError($field, 'min', ['min' => $min]);
        }
    }

    private function ruleMax(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        $max = (int) ($params[0] ?? 0);
        if (mb_strlen((string) $value) > $max) {
            $this->addError($field, 'max', ['max' => $max]);
        }
    }

    private function ruleBetween(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        $min = (int) ($params[0] ?? 0);
        $max = (int) ($params[1] ?? 0);
        $len = mb_strlen((string) $value);
        if ($len < $min || $len > $max) {
            $this->addError($field, 'between', ['min' => $min, 'max' => $max]);
        }
    }

    private function ruleNumeric(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        if (!is_numeric($value)) {
            $this->addError($field, 'numeric');
        }
    }

    private function ruleEmail(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'email');
        }
    }

    private function ruleString(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        if (!is_string($value)) {
            $this->addError($field, 'string');
        }
    }

    private function ruleIn(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        if (!in_array($value, $params)) {
            $this->addError($field, 'in');
        }
    }

    private function ruleRegex(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        if (!preg_match($params[0] ?? '//', (string) $value)) {
            $this->addError($field, 'regex');
        }
    }

    private function ruleConfirmed(string $field, mixed $value, array $params): void
    {
        $confirmationField = $field . '_confirmation';
        $confirmationValue = $this->data[$confirmationField] ?? null;
        if ($value !== $confirmationValue) {
            $this->addError($field, 'confirmed');
        }
    }

    private function ruleUnique(string $field, mixed $value, array $params): void
    {
        if ($value === null || $value === '') return;
        $table = $params[0] ?? '';
        $column = $params[1] ?? $field;
        $exceptId = $params[2] ?? null;

        if (!$table) return;

        $db = Database::getInstance();
        $qb = $db->table($table)->where($column, $value);
        if ($exceptId) {
            // 排除当前记录（用于更新时）
        }
        if ($qb->exists()) {
            $this->addError($field, 'unique');
        }
    }

    /**
     * 添加错误
     */
    private function addError(string $field, string $rule, array $params = []): void
    {
        $attribute = $this->attributes[$field] ?? $field;
        // 优先查找 field.rule 的自定义消息，其次 rule 的通用消息
        $message = $this->messages[$field . '.' . $rule]
                ?? $this->messages[$rule]
                ?? $rule;

        $search = array_map(fn($k) => ":{$k}", array_keys($params));
        $replace = array_values($params);
        $message = str_replace([':attribute'], [$attribute], $message);
        $message = str_replace($search, $replace, $message);

        $this->errors[$field][] = $message;
    }
}

/**
 * 验证异常类
 */
class ValidationException extends \RuntimeException
{
    private array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('验证失败');
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
