<?php
/**
 * Sign-up form.
 *
 * @var string $base_url
 * @var array<string, string> $errors  messages by field (nom, email, password, password_confirm, global)
 * @var array<string, string> $old     values typed before the error (never the passwords)
 */
$title = 'Créer un compte';
include __DIR__ . '/partials/header.php';

$errors = $errors ?? [];
$old    = $old ?? [];

/**
 * Error message under a field (with aria link to the input).
 */
$fieldError = function (string $field) use ($errors): string {
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="error" id="' . $field . '-error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> ' . htmlspecialchars($errors[$field]) . '</p>';
};

/**
 * aria attributes for an input that has an error.
 */
$invalid = function (string $field) use ($errors): string {
    return isset($errors[$field])
        ? ' aria-invalid="true" aria-describedby="' . $field . '-error"'
        : '';
};
?>
<div class="card">
    <h1>Créer un compte</h1>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php elseif ($errors !== []): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> Le formulaire contient des erreurs, veuillez corriger les champs indiqués.</p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url) ?>register" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <div class="field">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required maxlength="100" autocomplete="name"
                   value="<?= htmlspecialchars($old['nom'] ?? '') ?>"<?= $invalid('nom') ?>>
            <?= $fieldError('nom') ?>
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required autocomplete="email"
                   value="<?= htmlspecialchars($old['email'] ?? '') ?>"<?= $invalid('email') ?>>
            <?= $fieldError('email') ?>
        </div>

        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required minlength="8"
                   autocomplete="new-password"<?= $invalid('password') ?>>
            <p class="hint">Au moins 8 caractères.</p>
            <?= $fieldError('password') ?>
        </div>

        <div class="field">
            <label for="password_confirm">Confirmer le mot de passe</label>
            <input type="password" id="password_confirm" name="password_confirm" required
                   autocomplete="new-password"<?= $invalid('password_confirm') ?>>
            <?= $fieldError('password_confirm') ?>
        </div>

        <button type="submit">Créer mon compte</button>
    </form>

    <p class="muted">Déjà un compte ? <a href="<?= htmlspecialchars($base_url) ?>login">Se connecter</a></p>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
