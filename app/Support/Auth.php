<?php

declare(strict_types=1);

namespace App\Support;

final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id']);
    }

    public static function id(): ?int
    {
        return self::check() ? $_SESSION['admin_id'] : null;
    }

    public static function login(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $id;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id']);
        session_regenerate_id(true);
    }

    public static function requireAdmin(): void
    {
        if (!self::check()) {
            header('Location: /admin/login', true, 303);
            exit;
        }
    }

    public static function isPrimaryAdmin(): bool
    {
        $id = self::id();
        if ($id === null) return false;
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM administrators WHERE id = ? AND is_active = 1 AND is_primary = 1');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public static function requirePrimaryAdmin(): void
    {
        self::requireAdmin();
        if (!self::isPrimaryAdmin()) {
            header('Location: /admin', true, 303);
            exit;
        }
    }
}

