<?php

namespace App\Seo;

use App\Patterns\PatternLibrary;
use Illuminate\Contracts\View\Factory;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Routing\ViewController;
use Illuminate\Support\Str;

/**
 * The URLs in /sitemap.xml, derived from the route table and the pattern files.
 *
 * A new public page is listed as soon as its route exists. Nothing is dispatched,
 * so there is no session and no query. tests/Feature/Seo/SitemapCoverageTest.php
 * requests every page and fails when this list and the real responses disagree.
 */
class SitemapEntries
{
    /**
     * Named routes that look like pages here but are not indexable ones, for a
     * reason the route table doesn't show.
     *
     * @var list<string>
     */
    private const EXCLUDED = [
        'games.flw.login',    // redirects to the mary.is sign-in
        'games.flw.callback', // OAuth callback
        'games.flw.saved',    // redirects without a signed-in account
        'github.*',           // OAuth redirect and callback
        'tuitor.*',           // PR #23: its layout is noindex until Mary approves
        'privacy',            // PR #29: its layout is noindex
        'projects.slide-events-go',      // PR #28: queued, its layout is noindex
        'articles.go-bounded-crawl-api', // PR #28: queued, its layout is noindex
    ];

    public function __construct(
        private Router $router,
        private Factory $views,
        private PatternLibrary $patterns,
    ) {}

    /**
     * Absolute URLs, in route order, then one per pattern.
     *
     * @return list<string>
     */
    public function urls(): array
    {
        $urls = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if ($this->isIndexablePage($route)) {
                $urls[] = PageMeta::url($route->uri());
            }
        }

        foreach (array_keys($this->patterns->all()) as $slug) {
            $urls[] = PageMeta::url(route('patterns.show', $slug, false));
        }

        return array_values(array_unique($urls));
    }

    private function isIndexablePage(Route $route): bool
    {
        return in_array('GET', $route->methods(), true)
            && $route->parameterNames() === []
            && ! Str::is(self::EXCLUDED, (string) $route->getName())
            && $this->isOpenToEveryone($route)
            // sitemap.xml, state-plates.zip, livewire.min.js: files, not pages.
            && pathinfo($route->uri(), PATHINFO_EXTENSION) === ''
            && ltrim((string) $route->getControllerClass(), '\\') !== RedirectController::class
            && ! $this->isNoindexView($route);
    }

    /** In the web group, and served to signed-in and signed-out visitors alike. */
    private function isOpenToEveryone(Route $route): bool
    {
        $middleware = $route->middleware();
        $gates = ['auth', 'auth:*', 'guest', 'guest:*', 'signed', 'signed:*'];

        return in_array('web', $middleware, true)
            && array_filter($middleware, fn (string $name) => Str::is($gates, $name)) === [];
    }

    /** A Route::view() page whose own template carries a robots noindex tag. */
    private function isNoindexView(Route $route): bool
    {
        if (ltrim((string) $route->getControllerClass(), '\\') !== ViewController::class) {
            return false;
        }

        $path = $this->views->getFinder()->find($route->defaults['view']);

        return preg_match('/<meta\s+name="robots"[^>]*noindex/i', (string) file_get_contents($path)) === 1;
    }
}
