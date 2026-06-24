<?php

namespace App\Core;

/**
 * HTTP请求类
 *
 * 封装请求数据，提供安全和便捷的访问方式
 */
class Request
{
    private array $queryParams;
    private array $bodyParams;
    private array $files;
    private string $method;
    private string $uri;
    private array $headers;

    public function __construct()
    {
        $this->queryParams = $_GET;
        $this->bodyParams  = $this->sanitizeInput($_POST);
        $this->files       = $_FILES;
        $this->method      = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->uri         = $_SERVER['REQUEST_URI'] ?? '/';

        // 如果POST中有_method字段，覆盖请求方法（用于模拟PUT/DELETE）
        if ($this->method === 'POST' && $this->input('_method')) {
            $this->method = strtoupper($this->input('_method'));
        }

        $this->headers = $this->parseHeaders();
    }

    /**
     * 获取请求方法
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * 获取请求URI
     */
    public function uri(): string
    {
        return $this->uri;
    }

    /**
     * 获取URL路径（不含查询字符串）
     */
    public function path(): string
    {
        return parse_url($this->uri, PHP_URL_PATH) ?: '/';
    }

    /**
     * 获取查询参数
     */
    public function query(string $key = null, $default = null): mixed
    {
        if ($key === null) {
            return $this->queryParams;
        }
        return $this->queryParams[$key] ?? $default;
    }

    /**
     * 获取请求体参数（POST数据）
     */
    public function input(string $key = null, $default = null): mixed
    {
        if ($key === null) {
            return $this->bodyParams;
        }
        return $this->bodyParams[$key] ?? $default;
    }

    /**
     * 获取所有请求参数（合并GET和POST）
     */
    public function all(): array
    {
        return array_merge($this->queryParams, $this->bodyParams);
    }

    /**
     * 仅获取指定字段
     */
    public function only(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $this->input($key) ?? $this->query($key);
        }
        return $data;
    }

    /**
     * 检查是否存在某个参数
     */
    public function has(string $key): bool
    {
        return isset($this->bodyParams[$key]) || isset($this->queryParams[$key]);
    }

    /**
     * 检查是否缺少某个参数
     */
    public function missing(string $key): bool
    {
        return !$this->has($key);
    }

    /**
     * 获取上传的文件
     */
    public function file(string $key = null): ?array
    {
        if ($key === null) {
            return $this->files;
        }
        return $this->files[$key] ?? null;
    }

    /**
     * 检查是否有文件上传
     */
    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK;
    }

    /**
     * 获取请求头
     */
    public function header(string $key = null, $default = null): mixed
    {
        if ($key === null) {
            return $this->headers;
        }
        return $this->headers[strtolower($key)] ?? $default;
    }

    /**
     * 获取客户端IP
     */
    public function ip(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['HTTP_CLIENT_IP']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '127.0.0.1';
    }

    /**
     * 获取User-Agent
     */
    public function userAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * 是否AJAX请求
     */
    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * 获取上一个URL
     */
    public function previousUrl(): string
    {
        return $_SERVER['HTTP_REFERER'] ?? '/';
    }

    /**
     * 验证请求数据
     */
    public function validate(array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = new Validator($this->all(), $rules, $messages, $attributes);
        return $validator->validate();
    }

    /**
     * 解析请求头
     */
    private function parseHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerKey = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$headerKey] = $value;
            }
        }
        return $headers;
    }

    /**
     * 过滤输入数据
     */
    private function sanitizeInput(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeInput($value);
            } else {
                $sanitized[$key] = trim(htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
            }
        }
        return $sanitized;
    }
}
