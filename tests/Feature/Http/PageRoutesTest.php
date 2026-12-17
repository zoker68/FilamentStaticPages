<?php

declare(strict_types=1);

namespace Zoker\FilamentStaticPages\Tests\Feature\Http;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use ReflectionProperty;
use Zoker\FilamentMultisite\Http\Middleware\MultisiteMiddleware;
use Zoker\FilamentMultisite\Models\Site;
use Zoker\FilamentMultisite\Providers\FilamentMultisiteRouteServiceProvider;
use Zoker\FilamentStaticPages\Models\Page;
use Zoker\FilamentStaticPages\Tests\TestCase;

class PageRoutesTest extends TestCase
{
    private Site $site;

    protected function setUp(): void
    {
        $this->forgetMultisitePrefixes();

        parent::setUp();

        // Pages render inside <x-layouts.app>, which the host application provides.
        Blade::anonymousComponentPath(__DIR__ . '/../../fixtures/views/components');

        // The sites migration creates the default site, without a prefix.
        $this->site = Site::query()->default()->firstOrFail();
        // A prefixed site puts the multisite.* routes before the plain ones, as on a live multi-language site.
        Site::factory()->create(['prefix' => 'ru', 'locale' => 'ru']);
    }

    protected function tearDown(): void
    {
        // The add_parent_id_field migration's down() restores url to NOT NULL and would choke on the home page.
        Page::allSites()->whereNull('url')->delete();

        parent::tearDown();

        $this->forgetMultisitePrefixes();
    }

    protected function defineEnvironment($app): void
    {
        // The page routes run the "web" group, whose cookie encryption needs a key.
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
    }

    public function test_only_the_home_page_published_serves_the_home_page_and_404_elsewhere(): void
    {
        $this->publishPage(null);
        $this->registerPageRoutes();

        $this->get('/')->assertOk()->assertViewIs('fsp::blocks');
        $this->get('/missing-page')->assertNotFound();
    }

    public function test_a_page_is_served_next_to_the_home_page(): void
    {
        $this->publishPage(null);
        $this->publishPage('about');
        $this->registerPageRoutes();

        $this->get('/')->assertOk()->assertViewIs('fsp::blocks');
        $this->get('/about')->assertOk()->assertViewIs('fsp::blocks');
        $this->get('/missing-page')->assertNotFound();
    }

    public function test_an_empty_middleware_entry_left_without_zoker_shop_is_ignored(): void
    {
        config(['fsp.middlewares' => ['web', MultisiteMiddleware::class, null]]);
        $this->publishPage('about');
        $this->registerPageRoutes();

        $this->get('/about')->assertOk()->assertViewIs('fsp::blocks');
    }

    private function publishPage(?string $url): void
    {
        $page = new Page(['name' => 'P', 'url' => $url, 'layout' => 'app', 'published' => true]);
        $page->content = [];
        $page->setSite($this->site);
        $page->save();
    }

    // The routes read the published pages while they are registered, so register them again once the pages exist.
    private function registerPageRoutes(): void
    {
        require __DIR__ . '/../../../routes/web.php';

        Route::getRoutes()->refreshNameLookups();
    }

    // Static in filament-multisite: the "ru" prefix would leak into the routes of the next tests.
    private function forgetMultisitePrefixes(): void
    {
        (new ReflectionProperty(FilamentMultisiteRouteServiceProvider::class, 'multisiteAvailablePrefixes'))->setValue(null, null);
    }
}
