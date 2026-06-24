<?php

namespace App\Core;

/**
 * 视图渲染类
 *
 * 提供模板渲染、布局支持和数据传递
 */
class View
{
    private static string $viewsPath;
    private static array $sharedData = [];

    /**
     * 初始化视图路径
     */
    public static function init(): void
    {
        self::$viewsPath = dirname(__DIR__, 2) . '/resources/views';
    }

    /**
     * 渲染视图
     */
    public static function render(string $template, array $data = [], bool $withLayout = true): string
    {
        self::init();
        $data = array_merge(self::$sharedData, $data);
        extract($data, EXTR_SKIP);

        $viewFile = self::$viewsPath . '/' . str_replace('.', '/', $template) . '.php';

        if (!file_exists($viewFile)) {
            throw new \RuntimeException("视图文件不存在: {$template} ({$viewFile})");
        }

        ob_start();
        include $viewFile;
        $content = ob_get_clean();

        // 如果使用布局
        if ($withLayout && isset($layout)) {
            $layoutFile = self::$viewsPath . '/layouts/' . $layout . '.php';
            if (file_exists($layoutFile)) {
                ob_start();
                include $layoutFile;
                return ob_get_clean();
            }
        } elseif ($withLayout) {
            // 默认使用主布局
            $layoutFile = self::$viewsPath . '/layouts/main.php';
            if (file_exists($layoutFile)) {
                ob_start();
                include $layoutFile;
                return ob_get_clean();
            }
        }

        return $content;
    }

    /**
     * 直接输出渲染内容
     */
    public static function display(string $template, array $data = [], bool $withLayout = true): void
    {
        echo self::render($template, $data, $withLayout);
    }

    /**
     * 渲染纯内容（不使用布局）
     */
    public static function partial(string $template, array $data = []): string
    {
        return self::render($template, $data, false);
    }

    /**
     * 包含子视图组件
     */
    public static function component(string $template, array $data = []): string
    {
        return self::partial('components/' . $template, $data);
    }

    /**
     * 共享数据到所有视图
     */
    public static function share(string $key, mixed $value): void
    {
        self::$sharedData[$key] = $value;
    }

    /**
     * 渲染分页HTML
     */
    public static function pagination(array $paginate, string $baseUrl = ''): string
    {
        if ($paginate['last_page'] <= 1) {
            return '';
        }

        $currentPage = $paginate['current_page'];
        $lastPage    = $paginate['last_page'];
        $html        = '<nav><ul class="pagination justify-content-center">';

        // 上一页
        $html .= '<li class="page-item ' . ($currentPage <= 1 ? 'disabled' : '') . '">';
        $html .= '<a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">&laquo;</a>';
        $html .= '</li>';

        // 页码
        $start = max(1, $currentPage - 2);
        $end   = min($lastPage, $currentPage + 2);

        if ($start > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1">1</a></li>';
            if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }

        for ($i = $start; $i <= $end; $i++) {
            $html .= '<li class="page-item ' . ($i === $currentPage ? 'active' : '') . '">';
            $html .= '<a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a>';
            $html .= '</li>';
        }

        if ($end < $lastPage) {
            if ($end < $lastPage - 1) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $lastPage . '">' . $lastPage . '</a></li>';
        }

        // 下一页
        $html .= '<li class="page-item ' . ($currentPage >= $lastPage ? 'disabled' : '') . '">';
        $html .= '<a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">&raquo;</a>';
        $html .= '</li>';

        $html .= '</ul></nav>';
        return $html;
    }

    /**
     * HTML转义
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }

    /**
     * 格式化时间
     */
    public static function timeAgo(?string $datetime): string
    {
        if (!$datetime) return '未知';
        $time = strtotime($datetime);
        $diff = time() - $time;

        if ($diff < 60) return '刚刚';
        if ($diff < 3600) return floor($diff / 60) . '分钟前';
        if ($diff < 86400) return floor($diff / 3600) . '小时前';
        if ($diff < 604800) return floor($diff / 86400) . '天前';
        return date('Y-m-d H:i', $time);
    }

    /**
     * 格式化金额
     */
    public static function money(int $amount): string
    {
        return number_format($amount) . ' 学友币';
    }

    /**
     * JSON响应
     */
    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
