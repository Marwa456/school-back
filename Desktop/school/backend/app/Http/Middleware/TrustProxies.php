<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array|string|null
     */
    protected $proxies = '*';

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    // Explicit combination of Symfony forwarded header constants to support different Symfony versions
    protected $headers = \Symfony\Component\HttpFoundation\Request::HEADER_FORWARDED
        | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_FOR
        | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_HOST
        | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PROTO
        | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_PORT
        | \Symfony\Component\HttpFoundation\Request::HEADER_X_FORWARDED_AWS_ELB;
}
