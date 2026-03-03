<?php

class Controller
{
    protected array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../config/config.php';
        $this->startSecureSession();
        $this->enforceSessionTimeout();
    }

    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $csrf_token = $this->getCsrfToken();
        $flash = $this->consumeFlash();
        require __DIR__ . '/../app/views/' . $view . '.php';
    }

    protected function redirect(string $path): void
    {
        $base = rtrim($this->config['app']['base_url'], '/');
        header('Location: ' . $base . '/' . ltrim($path, '/'));
        exit;
    }

    protected function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', '1'); // requires HTTPS in production
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.use_strict_mode', '1');

            session_start();
        }
    }

    protected function enforceSessionTimeout(): void
    {
        if (!isset($_SESSION)) {
            return;
        }

        $timeout = $this->config['app']['session_timeout'] ?? 900;
        $now = time();

        if (isset($_SESSION['last_activity']) && ($now - $_SESSION['last_activity']) > $timeout) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']
                );
            }
            session_destroy();
        }

        $_SESSION['last_activity'] = $now;
    }

    protected function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrfToken(?string $token): bool
    {
        return isset($_SESSION['csrf_token'], $token) &&
            hash_equals($_SESSION['csrf_token'], $token);
    }

    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type, // success | danger | warning | info
            'message' => $message,
        ];
    }

    protected function consumeFlash(): ?array
    {
        if (empty($_SESSION['flash'])) {
            return null;
        }
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }

    protected function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

