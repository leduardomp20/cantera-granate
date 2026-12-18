<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'public'): void
    {
        View::render($view, $data, $layout);
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . Helpers::baseUrl($path));
        exit;
    }

    protected function requireCsrf(bool $isJson = false): void
    {
        if (Csrf::verifyRequest()) {
            return;
        }

        if ($isJson) {
            $this->json([
                'ok' => false,
                'message' => 'Token de seguridad CSRF inválido o expirado. Recargue la página e intente de nuevo.',
            ], 419);
        }

        Session::flash('error', 'Token de seguridad CSRF inválido o expirado. Por favor intente nuevamente.');
        $referer = $_SERVER['HTTP_REFERER'] ?? Helpers::baseUrl('/');
        header('Location: ' . $referer);
        exit;
    }

    protected function jsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
