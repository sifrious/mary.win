<?php

namespace App\Seo;

/**
 * Absolute URLs for the sitemap and for canonical tags.
 *
 * Built from config('app.url') rather than the request's host, so a forged Host
 * header or an untrusted proxy can't change what gets listed or canonicalized.
 */
class PageMeta
{
    /** The public URL of a path on this site; "/" keeps its trailing slash. */
    public static function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    /** The public URL of a named route that takes no parameters. */
    public static function canonical(string $routeName): string
    {
        return self::url(route($routeName, [], false));
    }
}
