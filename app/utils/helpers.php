<?php

declare(strict_types=1);

if (!function_exists('e')) {
    
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    
    function url(string $path = ''): string
    {
        return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('absolute_url')) {
    /**
     * URL absolue, notamment pour les liens envoyés par e-mail.
     */
    function absolute_url(string $path = ''): string
    {
        $base = defined('APP_URL') ? rtrim((string) APP_URL, '/') : '';

        if ($base === '') {
            return url($path);
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('csp_nonce')) {
    
    function csp_nonce(): string
    {
        try {
            $nonce = \Flight::app()->get('csp_nonce');
        } catch (\Throwable $exception) {
            return '';
        }

        return is_string($nonce) ? $nonce : '';
    }
}

if (!function_exists('icon')) {
    
    function icon(string $name, string $class = ''): string
    {
        $classes = 'icon' . ($class !== '' ? ' ' . $class : '');

        return '<svg class="' . e($classes) . '" aria-hidden="true"><use href="#i-' . e($name) . '"></use></svg>';
    }
}

if (!function_exists('partial')) {
    
    function partial(string $name, array $data = []): void
    {
        $file = dirname(__DIR__) . '/views/partials/' . $name . '.php';

        if (!is_file($file)) {
            return;
        }

        extract($data, EXTR_SKIP);
        require $file;
    }
}

if (!function_exists('role_label')) {
    
    function role_label(string $role): string
    {
        $labels = [
            'etudiant' => 'Étudiant',
            'responsable' => 'Responsable',
            'admin' => 'Administrateur',
        ];

        return $labels[$role] ?? ucfirst($role);
    }
}

if (!function_exists('statut_label')) {
    
    function statut_label(string $statut): string
    {
        $labels = [
            'en_attente' => 'En attente',
            'approuve' => 'Approuvé',
            'refuse' => 'Refusé',
        ];

        return $labels[$statut] ?? ucfirst($statut);
    }
}

if (!function_exists('statut_badge')) {
    
    function statut_badge(string $statut): string
    {
        $badges = [
            'en_attente' => 'badge--warning',
            'approuve' => 'badge--success',
            'refuse' => 'badge--danger',
        ];

        return $badges[$statut] ?? 'badge--neutral';
    }
}

if (!function_exists('initials')) {
    
    function initials(string $prenom, string $nom): string
    {
        $first = function_exists('mb_substr') ? mb_substr(trim($prenom), 0, 1) : substr(trim($prenom), 0, 1);
        $last = function_exists('mb_substr') ? mb_substr(trim($nom), 0, 1) : substr(trim($nom), 0, 1);

        return strtoupper($first . $last);
    }
}

if (!function_exists('flash_set')) {
    
    function flash_set(string $type, string $message, ?string $label = null): void
    {
        if (!in_array($type, ['success', 'error', 'warning', 'info'], true)) {
            $type = 'info';
        }

        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            $_SESSION['_flash'] = [];
        }

        $_SESSION['_flash'][] = [
            'type' => $type,
            'label' => $label,
            'message' => $message,
        ];
    }
}

if (!function_exists('date_fr')) {
    
    function date_fr(?int $timestamp = null): string
    {
        $timestamp ??= time();

        $days = [
            1 => 'lundi',
            2 => 'mardi',
            3 => 'mercredi',
            4 => 'jeudi',
            5 => 'vendredi',
            6 => 'samedi',
            7 => 'dimanche',
        ];

        $months = [
            1 => 'janvier',
            2 => 'février',
            3 => 'mars',
            4 => 'avril',
            5 => 'mai',
            6 => 'juin',
            7 => 'juillet',
            8 => 'août',
            9 => 'septembre',
            10 => 'octobre',
            11 => 'novembre',
            12 => 'décembre',
        ];

        $day = $days[(int) date('N', $timestamp)] ?? '';
        $month = $months[(int) date('n', $timestamp)] ?? '';

        return trim($day . ' ' . date('j', $timestamp) . ' ' . $month . ' ' . date('Y', $timestamp));
    }
}

if (!function_exists('flash_take')) {
    
    function flash_take(): array
    {
        $messages = $_SESSION['_flash'] ?? [];

        unset($_SESSION['_flash']);

        return is_array($messages) ? $messages : [];
    }
}

if (!function_exists('excerpt')) {
    
    function excerpt(string $text, int $length = 160): string
    {
        $clean = preg_replace('/\s+/u', ' ', strip_tags($text));

        if ($clean === null) {
            return '';
        }

        $clean = trim($clean);

        if ($clean === '') {
            return '';
        }

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($clean, 'UTF-8') <= $length) {
                return $clean;
            }

            return rtrim(mb_substr($clean, 0, $length, 'UTF-8')) . '…';
        }

        if (strlen($clean) <= $length) {
            return $clean;
        }

        return rtrim(substr($clean, 0, $length)) . '…';
    }
}
