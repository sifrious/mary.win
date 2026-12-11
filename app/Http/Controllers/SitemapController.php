<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * /sitemap.xml — the public, indexable pages, static and database-free.
 *
 * URLs are built from config('app.url') rather than the request's host so a
 * forged Host header or an untrusted proxy can't change what gets listed.
 */
class SitemapController extends Controller
{
    /**
     * Route names of the pages a search engine should index.
     *
     * @var list<string>
     */
    public const ROUTES = [
        'home',
        'talks.nativephp-patterns',
        'talks.loved',
        'games.four-letter-words',
        'games.license-plates',
        'games.license-plates.backgrounds',
        'kite.index',
    ];

    public function __invoke(): Response
    {
        $base = rtrim((string) config('app.url'), '/');

        $entries = array_map(
            fn (string $name) => '  <url><loc>'.e($base.route($name, [], false)).'</loc></url>',
            self::ROUTES,
        );

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode("\n", $entries)."\n"
            .'</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
