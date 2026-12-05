<?php
/**
 * Temporary home page.
 *
 * @var array{id_user: int, nom: string, email: string, role: string} $user
 */
$title = 'Accueil';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
?>

<div class="card">
    <h1>Bonjour <?= htmlspecialchars($user['nom']) ?></h1>
    <p class="muted">Page d'accueil provisoire.</p>

    <dl>
        <dt>E-mail</dt>
        <dd><code><?= htmlspecialchars($user['email']) ?></code></dd>

        <dt>Rôle</dt>
        <dd><code><?= htmlspecialchars($user['role']) ?></code></dd>
    </dl>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
