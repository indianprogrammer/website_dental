<?php
declare(strict_types=1);

final class View
{
    public static function render(string $template, array $data = []): string
    {
        $file = BASE_PATH . '/templates/' . ltrim($template, '/');
        if (!file_exists($file)) {
            return 'Template not found: ' . e($template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        $inner = (string) ob_get_clean();

        $layout = $data['_layout'] ?? null;
        if ($layout === null) {
            $layout = str_starts_with($template, 'admin/') ? 'layouts/admin.php' : 'layouts/public.php';
        }
        if ($layout === '') return $inner;

        $layoutFile = BASE_PATH . '/templates/' . ltrim($layout, '/');
        if (!file_exists($layoutFile)) return $inner;
        $content = $inner;
        extract($data, EXTR_SKIP);
        ob_start();
        include $layoutFile;
        return (string) ob_get_clean();
    }

    public static function partial(string $template, array $data = []): string
    {
        return self::render($template, array_merge($data, ['_layout' => '']));
    }
}
