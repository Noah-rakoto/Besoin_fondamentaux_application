<?php
namespace App\Middleware;

use flight\Engine;

class CsrfMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $request = $this->app->request();
        if ($request->method !== 'POST') {
            return;
        }

        $sent = (string) ($request->data->csrf_token ?? $request->getHeader('X-CSRF-Token'));
        $expected = (string) ($_SESSION['csrf_token'] ?? '');

        if ($expected === '' || !hash_equals($expected, $sent)) {
            $html = $this->app->view()->fetch('error', [
                'code' => 403,
                'message' => 'Le formulaire a expiré. Rechargez la page et réessayez.',
            ]);
            $this->app->halt(403, $html);
        }
    }
}