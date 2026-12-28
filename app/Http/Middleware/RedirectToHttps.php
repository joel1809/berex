<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToHttps
{
    /**
     * Send plain HTTP visits to HTTPS when the application address (APP_URL) uses it, so that passwords
     * never travel in clear. The host comes from the configuration, not from the request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $applicationUrl = (string) config('app.url');

        if (! $request->isSecure() && parse_url($applicationUrl, PHP_URL_SCHEME) === 'https') {
            return redirect()->away('https://'.parse_url($applicationUrl, PHP_URL_HOST).$request->getRequestUri(), Response::HTTP_MOVED_PERMANENTLY);
        }

        return $next($request);
    }
}
