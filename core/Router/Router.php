<?php

namespace Core\Router;

use App\Controllers\ErrorController;

class Router
{
    private array $routes   = [];
    private array $named    = [];
    private array $grouped  = [];
    private string $prefix  = '';
    private array $middleware = [];

    public function get(string $path, string|array $handler, string $name = ''): void
    {
        $this->addRoute('GET', $path, $handler, $name);
    }

    public function post(string $path, string|array $handler, string $name = ''): void
    {
        $this->addRoute('POST', $path, $handler, $name);
    }

    public function put(string $path, string|array $handler, string $name = ''): void
    {
        $this->addRoute('PUT', $path, $handler, $name);
    }

    public function delete(string $path, string|array $handler, string $name = ''): void
    {
        $this->addRoute('DELETE', $path, $handler, $name);
    }

    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $prev       = $this->prefix;
        $prevMw     = $this->middleware;
        $this->prefix     = $prev . $prefix;
        $this->middleware  = array_merge($prevMw, $middleware);
        $callback($this);
        $this->prefix     = $prev;
        $this->middleware  = $prevMw;
    }

    private function addRoute(string $method, string $path, string|array $handler, string $name): void
    {
        $full = $this->prefix . $path;
        $route = [
            'method'     => $method,
            'path'       => $full,
            'pattern'    => $this->toRegex($full),
            'handler'    => $handler,
            'middleware' => $this->middleware,
            'name'       => $name,
        ];
        $this->routes[] = $route;
        if ($name) $this->named[$name] = $route;
    }

    private function toRegex(string $path): string
    {
        $p = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        // Accepter avec ou sans slash final
        $p = rtrim($p, '/');
        return '#^' . $p . '/?$#';
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = strtok($uri, '?');
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) continue;
            if (!preg_match($route['pattern'], $uri, $m)) continue;

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            // Middleware
            foreach ($route['middleware'] as $mw) {
                $mwClass = "App\\Middleware\\$mw";
                (new $mwClass())->handle();
            }

            // Handler
            $this->call($route['handler'], $params);
            return;
        }

        // 404
        (new ErrorController())->notFound();
    }

    private function call(string|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
        } else {
            [$class, $method] = explode('@', $handler);
            $class = "App\\Controllers\\$class";
        }
        $controller = new $class();
        $controller->$method(...array_values($params));
    }

    public function url(string $name, array $params = []): string
    {
        if (!isset($this->named[$name])) return '/';
        $path = $this->named[$name]['path'];
        foreach ($params as $k => $v) {
            $path = str_replace('{' . $k . '}', $v, $path);
        }
        return $path;
    }
}
