<?php
/**
 * Generic error page, for every HTTP error code.
 *   $app->render('error', ['code' => 404]);
 *   $app->view()->fetch('error', ['code' => 403, 'message' => '...']);
 *
 * $message is optional and must be a text written for the user,
 * NEVER an exception message ($e->getMessage()) or anything technical.
 *
 * @var string $base_url
 * @var int|null $code
 * @var string|null $message
 */
$pages = [
    400 => ['Requête invalide', "La requête envoyée n'est pas valide."],
    403 => ['Accès refusé', "Vous n'avez pas le droit d'accéder à cette page."],
    404 => ['Page introuvable', "La page demandée n'existe pas."],
    405 => ['Action non autorisée', "Cette action n'est pas possible sur cette page."],
    500 => ['Erreur interne', 'Une erreur est survenue de notre côté. Veuillez réessayer plus tard.'],
];

$code = (int) ($code ?? 500);
[$title, $defaultMessage] = $pages[$code] ?? $pages[500];
$message = $message ?? $defaultMessage;

include __DIR__ . '/partials/header.php';
?>

<div class="card">
    <h1><?= $code ?> — <?= htmlspecialchars($title) ?></h1>
    <p class="muted"><span aria-hidden="true">⚠</span> <?= htmlspecialchars($message) ?></p>
    <a href="<?= htmlspecialchars($base_url) ?>">Retour à l'accueil</a>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
