<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureJsonApiResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        $response = $next($request);

        if ($response->headers->has('Content-Type')) {
            return $response;
        }

        $response->headers->set(
            'Content-Type',
            'application/json; charset=UTF-8'
        );

        return $response;
    }
}
