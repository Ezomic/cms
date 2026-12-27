<?php

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

if (! function_exists('localized_route')) {
    function localized_route(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route(($locale === 'nl' ? 'nl.' : '').$name, $parameters);
    }
}

if (! function_exists('alternate_locale_url')) {
    function alternate_locale_url(string $locale): string
    {
        $route = request()->route();

        if (! $route instanceof RoutingRoute || $route->getName() === null) {
            return localized_route('home', [], $locale);
        }

        $name = Str::after($route->getName(), 'nl.');

        // Routes that exist once (share images, the sitemap) have no twin in
        // the other language. Their error page still renders the language
        // switch, so it points at the home page instead of failing.
        if (! Route::has(($locale === 'nl' ? 'nl.' : '').$name)) {
            return localized_route('home', [], $locale);
        }

        return localized_route($name, $route->parameters(), $locale);
    }
}
