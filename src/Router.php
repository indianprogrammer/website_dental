<?php
declare(strict_types=1);

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, callable $handler): void { $this->add('POST', $path, $handler); }

    private function add(string $method, string $path, callable $handler): void
    {
        $this->routes[$method][$this->normalize($path)] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        $path = $this->normalize($path);
        $handler = $this->routes[$method][$path] ?? null;

        // Simple dynamic routes: /treatments/{slug} and /admin/leads/{id}
        if (!$handler) {
            foreach (($this->routes[$method] ?? []) as $route => $h) {
                $params = $this->match($route, $path);
                if ($params !== null) {
                    $handler = $h;
                    $_GET['_route_params'] = $params;
                    break;
                }
            }
        }

        if (!$handler) {
            http_response_code(404);
            echo View::render('public/404.php', ['pageTitle' => 'Page not found', 'robots' => 'noindex,follow', 'settings' => clinic()]);
            return;
        }

        $handler();
    }

    private function normalize(string $path): string
    {
        $p = '/' . trim($path, '/');
        return $p === '//' ? '/' : $p;
    }

    private function match(string $route, string $path): ?array
    {
        if (strpos($route, '{') === false) return null;
        $pattern = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $route);
        $pattern = '#^' . $pattern . '$#';
        if (preg_match($pattern, $path, $m)) {
            $params = [];
            foreach ($m as $k => $v) {
                if (is_string($k)) $params[$k] = $v;
            }
            return $params;
        }
        return null;
    }
}
