<?php
/**
 * Login form.
 *
 * @var string $base_url
 * @var string|null $error       generic message (bad credentials / server error)
 * @var array<string, string> $old  values typed before the error (never the password)
 * @var bool|null $registered    true right after a successful sign-up
 */
$title = 'Connexion';
include __DIR__ . '/partials/header.php';
?>
<div class="card">
    <h1>Connexion</h1>

    <?php if (!empty($registered)): ?>
        <p class="alert success" role="status"><span aria-hidden="true">✔</span> <strong>Succès :</strong> Compte créé, vous pouvez vous connecter.</p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url) ?>login" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required autocomplete="email" autofocus
                   value="<?= htmlspecialchars($old['email'] ?? '') ?>">
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>

        <button type="submit">Se connecter</button>
    </form>

    <p class="muted">Pas encore de compte ? <a href="<?= htmlspecialchars($base_url) ?>register">Créer un compte</a></p>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
