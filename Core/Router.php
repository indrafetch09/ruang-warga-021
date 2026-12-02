<?php

namespace Core;

use Core\Middleware\Middleware;

class Router
{
    protected $routes = [];

    public function add($method, $uri, $controller)
    {
        $this->routes[] = [
            'uri'        => $uri,
            'controller' => $controller,
            'method'     => $method,
            'middleware' => [],
        ];

        return $this;
    }

    public function get($uri, $controller)    { return $this->add('GET', $uri, $controller); }
    public function post($uri, $controller)   { return $this->add('POST', $uri, $controller); }
    public function delete($uri, $controller) { return $this->add('DELETE', $uri, $controller); }
    public function patch($uri, $controller)  { return $this->add('PATCH', $uri, $controller); }
    public function put($uri, $controller)    { return $this->add('PUT', $uri, $controller); }

    /** @param string|array $keys  contoh: 'auth' atau ['auth','rw'] */
    public function only($keys)
    {
        $this->routes[array_key_last($this->routes)]['middleware'] = (array) $keys;

        return $this;
    }

    public function route($uri, $method)
    {
        $method  = strtoupper($method);
        $uriSeen = false;

        foreach ($this->routes as $route) {
            if ($route['uri'] !== $uri) {
                continue;
            }

            $uriSeen = true;

            if ($route['method'] !== $method) {
                continue;
            }

            $mw = $route['middleware'];

            // Default-deny: semua /admin wajib punya middleware auth
            if (str_starts_with($uri, '/admin') && !in_array('auth', $mw, true)) {
                $this->abort(403);
            }

            Middleware::resolve($mw);
            Middleware::resolve('csrf'); // semua POST/PUT/PATCH/DELETE dicek CSRF di satu pintu

            return $this->dispatch($route['controller']);
        }

        $this->abort($uriSeen ? 405 : 404);
    }

    protected function dispatch($controller)
    {
        if (is_array($controller)) {
            [$class, $action] = $controller;
            return (new $class())->$action();
        }

        if (is_callable($controller)) {
            return call_user_func($controller);
        }

        if (is_string($controller) && str_contains($controller, '@')) {
            [$class, $action] = explode('@', $controller);
            if (!class_exists($class)) {
                $class = "App\\Controllers\\" . $class;
            }
            if (class_exists($class)) {
                return (new $class())->$action();
            }
        }

        if (is_string($controller)) {
            foreach (['Http/Controllers/', 'Http/controllers/', ''] as $prefix) {
                $path = base_path($prefix . $controller);
                if (file_exists($path)) {
                    return require $path;
                }
            }
        }

        $this->abort(404);
    }

    public function previousUrl()
    {
        return safe_back('/');
    }

    public function abort($code = 404)
    {
        http_response_code($code);

        $viewPath = base_path("views/{$code}.php");
        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            echo "<h1>Error {$code}</h1>";
        }

        die();
    }
}
