<?php

class DeprecationMiddleware
{
    public function before(): void
    {
        $response = Flight::response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2/commandes>; rel="successor-version"');
    }
}
