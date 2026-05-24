<?php

declare(strict_types=1);

namespace Flux\Core;

use Flux\Services\Settings;

final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_save_path(FLUX_STORAGE . '/sessions');
            session_start();
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user && in_array($user['role'], ['admin', 'owner'], true);
    }

    public static function login(array $user): void
    {
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: /login');
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Hozzáférés megtagadva'], 'minimal');
            exit;
        }
    }

    public static function maintenanceGate(): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->query('SELECT * FROM maintenance WHERE id = 1');
        $m = $stmt->fetch();
        if (!$m || !(int)$m['enabled']) {
            return;
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_contains($uri, '/admin') || str_contains($uri, '/install.php') || str_contains($uri, '/api/node')) {
            return;
        }

        if (self::isAdmin()) {
            return;
        }

        $allowed = array_filter(array_map('trim', explode(',', $m['allowed_ips'] ?? '')));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (in_array($ip, $allowed, true)) {
            return;
        }

        View::render('maintenance', [
            'title' => 'Karbantartás',
            'message' => $m['message'] ?? 'A panel karbantartás alatt áll.',
        ], 'minimal');
        exit;
    }
}
