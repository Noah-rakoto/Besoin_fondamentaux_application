<?php
namespace App\Middleware;

/**
 * AuthMiddleware that also requires the 'admin' role.
 */
class AdminMiddleware extends AuthMiddleware
{
    protected string $role = 'admin';
}
