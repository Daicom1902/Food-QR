<?php

namespace App\Core;

use Closure;
use Exception;

/**
 * Simple Router for MVC application
 */
class Router
{
    private array $routes = [];
    private string $basePath;

    public function __construct(string $basePath = '')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function get(string $path, $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function put(string $path, $handler): void
    {
        $this->addRoute('PUT', $path, $handler);
    }

    public function delete(string $path, $handler): void
    {
        $this->addRoute('DELETE', $path, $handler);
    }

    public function options(string $path, $handler): void
    {
        $this->addRoute('OPTIONS', $path, $handler);
    }

    private function addRoute(string $method, string $path, $handler): void
    {
        $normalizedPath = $this->normalizePath($path);
        $this->routes[$method][$normalizedPath] = $handler;
    }

    private function normalizePath(string $path): string
    {
        $path = $this->basePath . '/' . ltrim($path, '/');
        $path = preg_replace('#//+#', '/', $path);
        return rtrim($path, '/') ?: '/';
    }

    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($requestMethod === 'POST') {
            $override = $_POST['_method'] ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? null;
            if ($override) {
                $requestMethod = strtoupper($override);
                unset($_POST['_method']);
            }
        }
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $requestPath = rtrim($requestUri, '/') ?: '/';

        $routesForMethod = $this->routes[$requestMethod] ?? [];

        foreach ($routesForMethod as $routePath => $handler) {
            $pattern = $this->convertToRegex($routePath);
            if (preg_match($pattern, $requestPath, $matches)) {
                $params = $this->extractParams($matches);
                $this->callHandler($handler, $params);
                return;
            }
        }

        $this->notFound();
    }

    private function convertToRegex(string $path): string
    {
        $pattern = preg_replace('#\/#', '\\/', $path);
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^\/]+)', $pattern);
        return '/^' . $pattern . '$/';
    }

    private function extractParams(array $matches): array
    {
        $params = [];
        foreach ($matches as $key => $value) {
            if (!is_int($key)) {
                $params[$key] = $value;
            }
        }
        return $params;
    }

    private function callHandler($handler, array $params = [])
    {
        try {
            if ($handler instanceof Closure || is_callable($handler)) {
                return call_user_func_array($handler, $params);
            }

            if (is_string($handler)) {
                [$controllerName, $method] = explode('@', $handler);
                $controllerClass = 'App\\Controllers\\' . $controllerName;
                $controllerFile = __DIR__ . '/../controllers/' . $controllerName . '.php';

                if (!file_exists($controllerFile)) {
                    throw new Exception("Controller not found: {$controllerName}");
                }

                require_once $controllerFile;

                if (!class_exists($controllerClass)) {
                    throw new Exception("Controller class not found: {$controllerClass}");
                }

                $controllerInstance = new $controllerClass();
                
                // Set route params if controller has the method
                if (method_exists($controllerInstance, 'setRouteParams')) {
                    $controllerInstance->setRouteParams($params);
                }

                if (!method_exists($controllerInstance, $method)) {
                    throw new Exception("Method {$method} not found in {$controllerClass}");
                }

                return call_user_func_array([$controllerInstance, $method], array_values($params));
            }

            throw new Exception('Invalid route handler');
        } catch (Exception $e) {
            error_log("Router Error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    private function notFound(): void
    {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Route not found'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
