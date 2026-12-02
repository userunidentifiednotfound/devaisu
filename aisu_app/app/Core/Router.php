<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Small front-controller router with {param} placeholders and middleware.
 */
final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:string, middleware:array<int,string>}> */
    private array $routes = [];
    private string $prefix = '';
    private array $groupMiddleware = [];

    public function get(string $path, string $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, string $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function any(string $path, string $handler, array $middleware = []): void
    {
        $this->add('ANY', $path, $handler, $middleware);
    }

    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->groupMiddleware;
        $this->prefix = rtrim($previousPrefix . '/' . trim($prefix, '/'), '/');
        $this->groupMiddleware = array_merge($previousMiddleware, $middleware);
        $callback($this);
        $this->prefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    public function add(string $method, string $path, string $handler, array $middleware = []): void
    {
        $path = '/' . trim($this->prefix . '/' . trim($path, '/'), '/');
        if ($path === '/') {
            $path = '/';
        }
        $regex = '#^' . preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => $path,
            'regex'      => $regex,
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir));
        }
        $path = '/' . trim($path, '/');
        $method = strtoupper($method);
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== 'ANY' && $route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->runMiddleware($route['middleware']);
            $this->invoke($route['handler'], $params);
            return;
        }

        if ($allowed !== []) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowed)));
            View::render('errors/405', ['title' => 'Method not allowed'], 'public');
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found'], 'public');
    }

    private function runMiddleware(array $middleware): void
    {
        foreach ($middleware as $name) {
            switch ($name) {
                case 'csrf':
                    Security::requireCsrf();
                    Security::requireSameOrigin();
                    break;
                case 'auth':
                    if (!Auth::check()) {
                        flash('error', 'Please sign in to continue.');
                        $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '/dashboard';
                        header('Location: ' . url('login'), true, 302);
                        exit;
                    }
                    break;
                case 'admin':
                    if (!Auth::check()) {
                        flash('error', 'Please sign in to continue.');
                        header('Location: ' . url('login'), true, 302);
                        exit;
                    }
                    if (!Auth::isStaff()) {
                        http_response_code(403);
                        View::render('errors/403', ['title' => 'Access denied'], 'public');
                        exit;
                    }
                    break;
                case 'guest':
                    if (Auth::check()) {
                        header('Location: ' . url(Auth::isStaff() ? 'admin' : 'dashboard'), true, 302);
                        exit;
                    }
                    break;
                default:
                    if (str_starts_with($name, 'perm:')) {
                        if (!Auth::can(substr($name, 5))) {
                            http_response_code(403);
                            View::render('errors/403', ['title' => 'Access denied'], 'public');
                            exit;
                        }
                    }
            }
        }
    }

    private function invoke(string $handler, array $params): void
    {
        if (!str_contains($handler, '@')) {
            throw new \RuntimeException('Invalid route handler: ' . $handler);
        }
        [$class, $action] = explode('@', $handler, 2);
        $fqcn = str_starts_with($class, 'Aisu\\') ? $class : 'Aisu\\Controllers\\' . $class;
        if (!class_exists($fqcn)) {
            throw new \RuntimeException('Controller not found: ' . $fqcn);
        }
        $controller = new $fqcn();
        if (!method_exists($controller, $action)) {
            throw new \RuntimeException('Action not found: ' . $fqcn . '@' . $action);
        }
        $controller->{$action}(...array_values($params));
    }
}
