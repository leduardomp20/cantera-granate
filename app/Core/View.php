<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'public'): void
    {
        $viewsDir = dirname(__DIR__) . '/Views';
        $viewFile = $viewsDir . '/' . ltrim($view, '/') . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException("Vista no encontrada: {$view}");
        }

        $data['flashes'] = Session::consumeFlashes();
        $data['authUser'] = Auth::user();

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = $viewsDir . '/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout no encontrado: {$layout}");
        }

        require $layoutFile;
    }
}
