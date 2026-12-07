<?php

namespace app\utils;

class Session
{
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);

        session_start();
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);

        self::refresh($user);
        self::remove('_csrf');
    }

    public static function refresh(array $user): void
    {
        self::set('user', [
            'id' => (int) $user['id'],
            'nom' => (string) $user['nom'],
            'prenom' => (string) $user['prenom'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ]);
    }

    public static function user(): ?array
    {
        $user = self::get('user');

        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function role(): ?string
    {
        $user = self::user();

        return $user['role'] ?? null;
    }

    public static function csrfToken(): string
    {
        $token = self::get('_csrf');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            self::set('_csrf', $token);
        }

        return $token;
    }

    public static function verifyCsrf(?string $token): bool
    {
        $stored = self::get('_csrf');

        if (!is_string($stored) || $stored === '') {
            return false;
        }

        if (!is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($stored, $token);
    }

    public static function flash(string $type, string $message): void
    {
        $flashes = self::get('_flashes', []);

        if (!is_array($flashes)) {
            $flashes = [];
        }

        $flashes[] = [
            'type' => $type,
            'message' => $message,
        ];

        self::set('_flashes', $flashes);
    }

    public static function flashes(): array
    {
        $flashes = self::get('_flashes', []);

        self::remove('_flashes');

        return is_array($flashes) ? $flashes : [];
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        session_id('');
    }
}