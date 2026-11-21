<?php
declare(strict_types=1);

namespace Core;

final class View
{
    public static function render(string $template, string $title, array $data = []): void
    {
        $app = require APP_ROOT . '/config/app.php';
        require APP_ROOT . '/app/View/layouts/main.php';
    }
}
