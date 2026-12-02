<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Private application: ask every search engine and AI crawler not to index, archive, snippet or train on any response. */
class NoIndex
{
    public const DIRECTIVES = 'noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', self::DIRECTIVES);
        $response->headers->set('TDM-Reservation', '1'); // text-and-data-mining opt-out (TDMRep)

        return $response;
    }
}
