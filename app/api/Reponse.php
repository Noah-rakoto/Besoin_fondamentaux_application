<?php

namespace App\api;

use flight\Engine;

class Reponse
{
    /**  
     * @param mixed $data
     */
    public static function ok(Engine $app, $data, int $code = 200): void
    {
        $app->json($data, $code);
    }

    public static function erreur(Engine $app, string $message, int $code): void
    {
        $app->json(['erreur' => $message], $code);
    }
}