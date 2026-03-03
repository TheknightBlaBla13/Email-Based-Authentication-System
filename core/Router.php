<?php

class Router
{
    public function dispatch(): void
    {
        // Fallback routing when rewrite isn't available (e.g. /public/index.php?r=login)
        $queryRoute = trim((string)($_GET['r'] ?? $_GET['url'] ?? ''), '/');
        if ($queryRoute !== '') {
            $path = $queryRoute;
        } else {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        }
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir !== '' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir));
        }
        $path = trim($path, '/');
        if ($path === '' || $path === 'index.php') {
            $path = 'login';
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $routes = [
            'GET' => [
                'register' => ['AuthController', 'showRegister'],
                'login' => ['AuthController', 'showLogin'],
                'verify-email' => ['AuthController', 'verifyEmail'],
                'otp' => ['AuthController', 'showOtp'],
                'home' => ['AuthController', 'home'],
            ],
            'POST' => [
                'register' => ['AuthController', 'register'],
                'login' => ['AuthController', 'login'],
                'otp' => ['AuthController', 'verifyOtp'],
                'resend-otp' => ['AuthController', 'resendOtp'],
                'logout' => ['AuthController', 'logout'],
            ],
        ];

        if (!isset($routes[$method][$path])) {
            http_response_code(404);
            echo '404 Not Found';
            return;
        }

        [$controllerName, $action] = $routes[$method][$path];
        $controllerFile = __DIR__ . '/../app/controllers/' . $controllerName . '.php';

        if (!file_exists($controllerFile)) {
            http_response_code(500);
            echo 'Controller file missing';
            return;
        }

        require_once $controllerFile;

        if (!class_exists($controllerName)) {
            http_response_code(500);
            echo 'Controller class not found';
            return;
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $action)) {
            http_response_code(500);
            echo 'Action not found';
            return;
        }

        $controller->{$action}();
    }
}

