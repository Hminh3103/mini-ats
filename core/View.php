<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

final class View
{
    /**
     * Render app/View/{view}.php rồi lồng vào layout (nếu có).
     * Trong view/layout, biến $content chứa phần đã render của view con.
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::renderFile($view, $data);
        if ($layout === null) {
            return $content;
        }

        return self::renderFile($layout, $data + ['content' => $content]);
    }

    /** Render một partial dùng chung, vd: partials/flash. */
    public static function partial(string $view, array $data = []): string
    {
        return self::renderFile($view, $data);
    }

    private static function renderFile(string $view, array $data): string
    {
        $file = BASE_PATH . '/app/View/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Không tìm thấy view: $view");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
