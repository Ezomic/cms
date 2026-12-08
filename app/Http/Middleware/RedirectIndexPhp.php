<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /index.php is the front controller, so it answers every path it prefixes
 * with a 200 and a canonical that names itself. Send those to the real URL.
 */
class RedirectIndexPhp
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $uri = $request->getRequestUri();

        if (! $request->isMethodSafe() || preg_match('#^/index\.php(?=[/?]|$)#', $uri) !== 1) {
            return $next($request);
        }

        $rest = substr($uri, strlen('/index.php'));

        return redirect($request->getSchemeAndHttpHost().'/'.ltrim($rest, '/'), 301);
    }
}
