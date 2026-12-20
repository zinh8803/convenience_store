<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

class ApiArchitectureTest extends TestCase
{
    public function test_health_endpoint_returns_data_and_request_id_header(): void
    {
        $response = $this->get('/api/v1/health');

        $response->assertOk()
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure([
                'data' => ['status', 'timestamp_utc'],
            ]);
    }

    public function test_unauthenticated_api_request_without_accept_header_returns_401_json(): void
    {
        $response = $this->get('/api/v1/me');

        $response->assertStatus(401)
            ->assertHeader('X-Request-Id')
            ->assertJsonStructure([
                'error' => ['code', 'message'],
                'request_id',
            ]);
    }

    public function test_all_repository_contracts_services_and_controllers_resolve_from_container(): void
    {
        $directories = [
            app_path('Repositories/Contracts') => 'App\\Repositories\\Contracts\\',
            app_path('Services/Admin') => 'App\\Services\\Admin\\',
            app_path('Services/Customer') => 'App\\Services\\Customer\\',
            app_path('Services/Cms') => 'App\\Services\\Cms\\',
            app_path('Http/Controllers/Admin') => 'App\\Http\\Controllers\\Admin\\',
            app_path('Http/Controllers/Customer') => 'App\\Http\\Controllers\\Customer\\',
            app_path('Http/Controllers/Cms') => 'App\\Http\\Controllers\\Cms\\',
        ];

        $resolvedCount = 0;

        foreach ($directories as $dir => $namespacePrefix) {
            foreach (glob($dir . '/*.php') ?: [] as $file) {
                $class = $namespacePrefix . basename($file, '.php');
                if ($class === 'App\\Repositories\\Contracts\\BaseRepositoryInterface') {
                    continue;
                }

                $instance = $this->app->make($class);
                $this->assertInstanceOf($class, $instance);
                $resolvedCount++;
            }
        }

        $this->assertGreaterThanOrEqual(45, $resolvedCount);
    }

    public function test_all_form_requests_and_json_resources_are_valid(): void
    {
        $requestFiles = array_merge(
            glob(app_path('Http/Requests/Admin/*.php')) ?: [],
            glob(app_path('Http/Requests/Customer/*.php')) ?: [],
            glob(app_path('Http/Requests/Cms/*.php')) ?: [],
        );

        foreach ($requestFiles as $file) {
            $group = basename(dirname($file));
            $class = "App\\Http\\Requests\\{$group}\\" . basename($file, '.php');
            $this->assertTrue(is_subclass_of($class, FormRequest::class), "{$class} must extend FormRequest");

            /** @var FormRequest $req */
            $req = new $class();
            $this->assertIsArray($req->rules());
        }

        $resourceFiles = array_merge(
            glob(app_path('Http/Resources/Admin/*.php')) ?: [],
            glob(app_path('Http/Resources/Customer/*.php')) ?: [],
            glob(app_path('Http/Resources/Cms/*.php')) ?: [],
        );

        foreach ($resourceFiles as $file) {
            $group = basename(dirname($file));
            $class = "App\\Http\\Resources\\{$group}\\" . basename($file, '.php');
            $this->assertTrue(is_subclass_of($class, JsonResource::class), "{$class} must extend JsonResource");
            $ref = new ReflectionClass($class);
            $this->assertTrue($ref->hasMethod('toArray'));
        }

        $this->assertGreaterThanOrEqual(50, count($requestFiles));
        $this->assertGreaterThanOrEqual(30, count($resourceFiles));
    }

    public function test_all_registered_v1_routes_point_to_existing_controller_methods(): void
    {
        $v1Routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1'));

        $this->assertGreaterThanOrEqual(90, $v1Routes->count());

        foreach ($v1Routes as $route) {
            $action = $route->getAction('uses');
            if (is_string($action) && str_contains($action, '@')) {
                [$controller, $method] = explode('@', $action);
                $this->assertTrue(class_exists($controller), "Missing controller {$controller}");
                $this->assertTrue(method_exists($controller, $method), "Missing method {$controller}::{$method}()");
            }
        }
    }
}
