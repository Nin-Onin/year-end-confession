<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * Check 5: nobody can edit or delete a confession. ConfessionsTableTest shows that
 * the database refuses it too.
 */
class ConfessionRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(Confessions::class, new FakeConfessions);
        // The short error page of the live site, instead of the slow one for developers.
        config(['app.debug' => false]);
    }

    #[DataProvider('requestsThatWouldChangeSomething')]
    public function test_put_patch_and_delete_are_refused(string $method, string $path): void
    {
        $visitor = (new Visitor($this))->writeAs('Secret Admirer');

        $visitor->request($method, $path, $visitor->writeForm('Changed'))->assertMethodNotAllowed();
        // A form can ask for the same thing in a field called "_method".
        $visitor->post($path, $visitor->writeForm('Changed', ['_method' => $method]))->assertMethodNotAllowed();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function requestsThatWouldChangeSomething(): iterable
    {
        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            foreach (['/write', '/sent', '/mine', '/name', '/admin', '/admin/csv', '/pictures/00000000-0000-4000-8000-000000000000'] as $path) {
                yield "{$method} {$path}" => [$method, $path];
            }
        }
    }

    public function test_these_are_all_the_routes_there_are(): void
    {
        $this->assertSame([
            'GET /',
            'GET /admin',
            'GET /admin/csv',
            'GET /admin/login',
            'GET /mine',
            'GET /name',
            'GET /pictures/{picture}',
            'GET /privacy',
            'GET /sent',
            'GET /write',
            'POST /admin/login',
            'POST /admin/logout',
            'POST /admin/switch',
            'POST /mine',
            'POST /mine/hide',
            'POST /name',
            'POST /write',
        ], $this->siteRoutes()
            ->map(fn (Route $route): string => $route->methods()[0].' /'.ltrim($route->uri(), '/'))
            ->sort()->values()->all());
    }

    public function test_no_route_limits_how_often_it_is_used(): void
    {
        foreach ($this->siteRoutes() as $route) {
            $this->assertStringNotContainsStringIgnoringCase(
                'throttle',
                implode(' ', Router::gatherRouteMiddleware($route)),
                $route->uri(),
            );
        }
    }

    /**
     * Without the framework's own health check and file routes.
     *
     * @return Collection<int, Route>
     */
    private function siteRoutes(): Collection
    {
        return collect(Router::getRoutes()->getRoutes())
            ->reject(fn (Route $route): bool => $route->uri() === 'up' || str_starts_with($route->uri(), 'storage/'));
    }
}
