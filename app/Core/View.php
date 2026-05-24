<?php

declare(strict_types=1);

namespace Flux\Core;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);
        $config = $GLOBALS['flux_config'] ?? [];
        $user = $_SESSION['user'] ?? null;

        ob_start();
        require FLUX_APP . '/Views/' . $template . '.php';
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        require FLUX_APP . '/Views/layouts/' . $layout . '.php';
    }

    public static function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
