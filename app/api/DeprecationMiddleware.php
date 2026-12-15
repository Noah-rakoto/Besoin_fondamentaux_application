<?php

declare(strict_types=1);

namespace App\api;

use flight\Engine;

class DeprecationMiddleware
{
    public const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';

    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $response = $this->app->response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', self::SUNSET);
        $response->header('Link', '</api/v2>; rel="successor-version"');
    }
}
