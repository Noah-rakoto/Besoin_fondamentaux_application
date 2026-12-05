<?php
namespace App\Middleware;

use flight\Engine;

/**
 * AuthMiddleware with the 'admin' role, so it can be attached by class name.
 */
class AdminMiddleware extends AuthMiddleware
{
    public function __construct(Engine $app)
    {
        parent::__construct($app, 'admin');
    }
}
