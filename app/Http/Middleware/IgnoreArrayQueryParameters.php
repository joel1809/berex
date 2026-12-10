<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IgnoreArrayQueryParameters
{
    /**
     * Drop the query parameters sent as arrays (?q[]=a): every filter of the application takes a
     * single value, and an array would otherwise reach code expecting a string and fail.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query->all();
        $scalarQuery = array_filter($query, fn (mixed $value): bool => ! is_array($value));

        if (count($scalarQuery) !== count($query)) {
            $request->query->replace($scalarQuery);
        }

        return $next($request);
    }
}
