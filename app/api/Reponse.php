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

    /**
     * Erreur au format v2 : { "erreur": { "code", "message", "champs" } }.
     * "champs" n'apparaît que s'il y a des erreurs par champ (validation).
     *
     * @param array<string, string> $champs  message par champ
     */
    public static function erreurV2(Engine $app, string $code, string $message, int $statut, array $champs = []): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }

        $app->json(['erreur' => $erreur], $statut);
    }
}