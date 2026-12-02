<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Plain PHP view renderer.
 */
final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $view, array $data = [], string $layout = 'public'): string
    {
        $file = APP_BASE . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $view);
        }
        $data = array_merge(self::$shared, $data);
        $content = self::capture($file, $data);
        if ($layout === 'none' || $layout === '') {
            echo $content;
            return $content;
        }
        $layoutFile = APP_BASE . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException('Layout not found: ' . $layout);
        }
        $data['content'] = $content;
        echo self::capture($layoutFile, $data);
        return $content;
    }

    public static function partial(string $view, array $data = []): void
    {
        $file = APP_BASE . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (is_file($file)) {
            extract(array_merge(self::$shared, $data), EXTR_SKIP);
            include $file;
        }
    }

    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }
}
