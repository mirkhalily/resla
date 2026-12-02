<?php

class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $this->routes[] = compact('method', 'path', 'handler', 'middleware');
    }

    public function dispatch(string $uri, string $method): void
    {
        $uri = parse_url($uri, PHP_URL_PATH) ?: '/';
        $uri = rtrim($uri, '/') ?: '/';

        foreach ($this->routes as $route) {
            $pattern = $this->toRegex($route['path']);
            if ($route['method'] === $method && preg_match($pattern, $uri, $matches)) {
                foreach ($route['middleware'] as $mw) {
                    $this->runMiddleware($mw);
                }
                $params = array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
                [$class, $methodName] = $route['handler'];
                $controller = new $class();
                $controller->$methodName(...array_values($params));
                return;
            }
        }

        http_response_code(404);
        view('errors.404');
    }

    private function toRegex(string $path): string
    {
        $pattern = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function runMiddleware(string $name): void
    {
        // ⚡ پشتیبانی از can:permission.key
        if (str_starts_with($name, 'can:')) {
            $perm = substr($name, 4);
            if (!\App\Auth::can($perm)) {
                http_response_code(403);
                view('errors.403');
                exit;
            }
            return;
        }

        switch ($name) {
            case 'auth':
                if (!\App\Auth::check()) {
                    redirect('/login');
                }
                break;
            case 'guest':
                if (\App\Auth::check()) {
                    redirect('/dashboard');
                }
                break;
            case 'admin':
                if (!\App\Auth::hasRole('admin')) {
                    http_response_code(403);
                    view('errors.403');
                    exit;
                }
                break;
            case 'hr':
                if (!\App\Auth::hasAnyRole(['admin', 'hr'])) {
                    http_response_code(403);
                    view('errors.403');
                    exit;
                }
                break;
            case 'finance':
                if (!\App\Auth::hasAnyRole(['admin', 'finance'])) {
                    http_response_code(403);
                    view('errors.403');
                    exit;
                }
                break;
        }
    }
}