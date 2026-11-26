<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * Render template PHP trong app/View, bọc trong layout nếu có.
 */
final class View
{
    private const VIEW_DIR = BASE_PATH . '/app/View/';

    /**
     * Render view rồi đặt kết quả vào $content của layout.
     * Truyền $layout = null để render view không có layout.
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::partial($view, $data);

        if ($layout === null) {
            return $content;
        }

        return self::partial($layout, $data + ['content' => $content]);
    }

    /**
     * Render một template (view con, partial) và trả về chuỗi HTML.
     */
    public static function partial(string $view, array $data = []): string
    {
        $file = self::VIEW_DIR . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Không tìm thấy view: {$view}");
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
