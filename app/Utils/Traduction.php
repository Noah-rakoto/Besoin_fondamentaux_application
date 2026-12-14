<?php

namespace App\Utils;

/**
 * Textes de l'interface dans la langue de l'utilisateur.
 * Un fichier par langue : app/lang/fr.php, app/lang/en.php (clé => texte).
 *
 * Ajouter une langue : créer app/lang/xx.php avec les mêmes clés et l'ajouter à LANGUES.
 */
class Traduction
{
    public const LANGUES = ['fr' => 'Français', 'en' => 'English'];

    private const DEFAUT = 'fr';

    private string $langue;

    /** @var array<string, string> */
    private array $textes;

    public function __construct(string $langue)
    {
        // Le nom du fichier vient toujours de la liste LANGUES, jamais directement de l'utilisateur
        $this->langue = self::estLangue($langue) ? $langue : self::DEFAUT;
        $this->textes = array_merge(self::charger(self::DEFAUT), self::charger($this->langue));
    }

    public static function estLangue(string $langue): bool
    {
        return array_key_exists($langue, self::LANGUES);
    }

    public function langue(): string
    {
        return $this->langue;
    }

    /**
     * Texte d'une clé, non échappé : utiliser htmlspecialchars() dans les vues.
     * Clé absente de la langue : texte français. Clé inconnue : la clé elle-même.
     *
     * @param array<string, string> $params  ex. [':label' => 'Loyer']
     */
    public function t(string $cle, array $params = []): string
    {
        return strtr($this->textes[$cle] ?? $cle, $params);
    }

    /**
     * @return array<string, string>
     */
    private static function charger(string $langue): array
    {
        return require __DIR__ . '/../lang/' . $langue . '.php';
    }
}
