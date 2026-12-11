<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteResolutionTest extends TestCase
{
    public function test_every_route_controller_class_and_method_exists(): void
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getAction('uses');

            if (! is_string($action)) {
                continue;
            }

            [$class, $method] = array_pad(explode('@', $action), 2, '__invoke');

            $this->assertTrue(class_exists($class), "controller tidak ada: {$class} pada {$route->uri()}");
            $this->assertTrue(method_exists($class, $method), "method tidak ada: {$class}@{$method}");
        }
    }

    public function test_every_middleware_alias_points_to_existing_class(): void
    {
        foreach (app('router')->getMiddleware() as $alias => $class) {
            $this->assertTrue(class_exists($class), "alias middleware {$alias} menunjuk class yang tidak ada");
        }
    }
}
