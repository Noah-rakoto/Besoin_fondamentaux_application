<?php
/**
 * Access denied.
 *
 * @var string $base_url
 */
$title = 'Accès refusé';
include __DIR__ . '/partials/header.php';
?>

<div class="card">
    <h1>403 — Accès refusé</h1>
    <p class="muted">⛔ Cette page est réservée aux administrateurs.</p>
    <a href="<?= htmlspecialchars($base_url) ?>">Retour à l'accueil</a>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>