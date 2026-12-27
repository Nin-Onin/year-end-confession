<?php

namespace Tests\Feature;

use App\Confessions\Confessions;
use App\Http\Middleware\PreventForgery;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route as Router;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FakeConfessions;
use Tests\TestCase;
use Tests\Visitor;

/**
 * Check 5: nobody can edit a confession, and only Onin can delete one. AdminPageTest covers
 * that button. ConfessionsTableTest shows that the database refuses everything else.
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
            foreach (['/write', '/sent', '/mine', '/name', '/admin', '/admin/csv', '/admin/delete', '/pictures/00000000-0000-4000-8000-000000000000'] as $path) {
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
            'GET /login/google',
            'GET /login/google/callback',
            'GET /mine',
            'GET /name',
            'GET /pictures/{picture}',
            'GET /privacy',
            'GET /sent',
            'GET /write',
            'POST /admin/delete',
            'POST /admin/login',
            'POST /admin/logout',
            'POST /admin/switch',
            'POST /logout',
            'POST /name',
            'POST /write',
        ], $this->routes()
            ->map(fn (Route $route): string => $route->methods()[0].' /'.ltrim($route->uri(), '/'))
            ->sort()->values()->all());
    }

    public function test_no_route_limits_how_often_it_is_used(): void
    {
        foreach ($this->routes() as $route) {
            $this->assertStringNotContainsStringIgnoringCase(
                'throttle',
                implode(' ', Router::gatherRouteMiddleware($route)),
                $route->uri(),
            );
        }
    }

    /**
     * SPEC.md, section 11: a page on another site can't make someone's browser send or delete
     * something here. NameTest and NothingIsLostTest show what the check does.
     */
    public function test_every_form_is_checked_for_forgery(): void
    {
        $forms = $this->routes()->filter(fn (Route $route): bool => in_array('POST', $route->methods(), true));

        $this->assertCount(7, $forms);

        foreach ($forms as $route) {
            $this->assertContains(PreventForgery::class, Router::gatherRouteMiddleware($route), $route->uri());
        }
    }

    /**
     * @return Collection<int, Route>
     */
    private function routes(): Collection
    {
        // Only the kernel tells the router what every page has to pass, in the group "web".
        $this->app->make(Kernel::class);

        return collect(Router::getRoutes()->getRoutes());
    }
}
