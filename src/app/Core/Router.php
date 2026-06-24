<?php

namespace App\Core;

/**
 * 路由器
 *
 * 解析URL并将请求分发到对应的控制器和方法
 */
class Router
{
    private array $routes = [];
    private array $groupMiddleware = [];
    private string $prefix = '';

    /**
     * 注册GET路由
     */
    public function get(string $uri, $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $uri, $handler, $middleware);
    }

    /**
     * 注册POST路由
     */
    public function post(string $uri, $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $uri, $handler, $middleware);
    }

    /**
     * 注册PUT路由
     */
    public function put(string $uri, $handler, array $middleware = []): self
    {
        return $this->addRoute('PUT', $uri, $handler, $middleware);
    }

    /**
     * 注册DELETE路由
     */
    public function delete(string $uri, $handler, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $uri, $handler, $middleware);
    }

    /**
     * 路由分组
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->groupMiddleware;

        if (isset($options['prefix'])) {
            $this->prefix = $previousPrefix . '/' . trim($options['prefix'], '/');
        }
        if (isset($options['middleware'])) {
            $this->groupMiddleware = array_merge($this->groupMiddleware, (array) $options['middleware']);
        }

        $callback($this);

        $this->prefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    /**
     * 添加路由
     */
    private function addRoute(string $method, string $uri, $handler, array $middleware): self
    {
        $uri = $this->prefix . '/' . trim($uri, '/');
        $uri = $uri === '/' ? '/' : rtrim($uri, '/');

        // 将 /user/{id} 转换为正则
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $uri);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method'     => $method,
            'pattern'    => $pattern,
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];

        return $this;
    }

    /**
     * 处理请求并分发
     */
    public function dispatch(Request $request): mixed
    {
        $method = $request->method();
        $uri = $request->uri();

        // 移除查询字符串
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = $uri === '/' ? '/' : rtrim($uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                // 提取命名参数
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // 执行中间件
                foreach ($route['middleware'] as $middlewareClass) {
                    $middleware = new $middlewareClass();
                    $result = $middleware->handle($request, function ($req) {
                        return null;
                    });
                    if ($result !== null) {
                        return $result;
                    }
                }

                // 执行处理器
                return $this->callHandler($route['handler'], $params, $request);
            }
        }

        // 未找到路由
        return $this->handleNotFound();
    }

    /**
     * 调用路由处理器
     */
    private function callHandler($handler, array $params, Request $request): mixed
    {
        if (is_callable($handler)) {
            return call_user_func_array($handler, array_values($params));
        }

        if (is_string($handler) && str_contains($handler, '@')) {
            [$controller, $action] = explode('@', $handler);

            // 尝试前台控制器
            $controllerClass = "App\\Controllers\\{$controller}";
            if (!class_exists($controllerClass)) {
                // 尝试后台控制器
                $controllerClass = "App\\Controllers\\Admin\\{$controller}";
            }

            if (!class_exists($controllerClass)) {
                throw new \RuntimeException("控制器不存在: {$controller}");
            }

            $instance = new $controllerClass();
            return call_user_func_array([$instance, $action], array_values($params));
        }

        throw new \RuntimeException("无效的路由处理器");
    }

    /**
     * 处理404
     */
    private function handleNotFound(): string
    {
        http_response_code(404);
        if (file_exists($viewPath = dirname(__DIR__, 2) . '/resources/views/errors/404.php')) {
            return View::render('errors/404', [], false);
        }
        return '<h1>404 - 页面未找到</h1>';
    }

    /**
     * 获取已注册的路由
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
