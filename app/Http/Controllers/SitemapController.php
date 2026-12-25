<?php

namespace App\Http\Controllers;

use App\Seo\SitemapEntries;
use Illuminate\Http\Response;

/**
 * /sitemap.xml — the public, indexable pages, session-free and database-free.
 *
 * Format: https://www.sitemaps.org/protocol.html
 *
 * No lastmod: no page stores a modification date, and Google only uses the value
 * when it is verifiably accurate. No priority or changefreq: Google ignores both.
 * https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap
 */
class SitemapController extends Controller
{
    public function __invoke(SitemapEntries $entries): Response
    {
        $urls = array_map(
            fn (string $url) => '  <url><loc>'.e($url).'</loc></url>',
            $entries->urls(),
        );

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode("\n", $urls)."\n"
            .'</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
