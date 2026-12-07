<?php
/**
 * Change password form.
 *
 * @var string $base_url
 * @var array<string, string>|null $errors  messages by field (old_password, new_password, new_password_confirm, global)
 * @var string|null $success                message after a successful change
 */
$title = 'Changer mon mot de passe';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mon profil' => 'profile', 'Mot de passe' => null];
include __DIR__ . '/partials/breadcrumb.php';

$errors = $errors ?? [];
?>
<div class="card">
    <h1>Changer mon mot de passe</h1>

    <?php if (!empty($success)): ?>
        <p class="alert success" role="status"><span aria-hidden="true">✔</span> <strong>Succès :</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url) ?>profile/change-password" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <div class="field">
            <label for="old_password">Ancien mot de passe</label>
            <input type="password" id="old_password" name="old_password" required autocomplete="current-password">
            <?php if (isset($errors['old_password'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['old_password']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="new_password">Nouveau mot de passe</label>
            <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
            <p class="hint">Au moins 8 caractères.</p>
            <?php if (isset($errors['new_password'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['new_password']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="new_password_confirm">Confirmer le nouveau mot de passe</label>
            <input type="password" id="new_password_confirm" name="new_password_confirm" required autocomplete="new-password">
            <?php if (isset($errors['new_password_confirm'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['new_password_confirm']) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Changer le mot de passe</button>
    </form>

    <p class="muted"><a href="<?= htmlspecialchars($base_url) ?>profile">← Retour au profil</a></p>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
