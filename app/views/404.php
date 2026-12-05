<?php
/**
 * Page not found.
 *
 * @var string $base_url
 */
$title = 'Page introuvable';
include __DIR__ . '/partials/header.php';
?>

<div class="card">
    <h1>404 — Page introuvable</h1>
    <p class="muted">La page demandée n'existe pas.</p>
    <a href="<?= htmlspecialchars($base_url) ?>">Retour à l'accueil</a>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
