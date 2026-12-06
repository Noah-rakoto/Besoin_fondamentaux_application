<?php
/**
 * Edit profile form (name + e-mail).
 *
 * @var string $base_url
 * @var array{id_user: int, nom: string, email: string, role: string} $user
 * @var array<string, string>|null $errors  messages by field (nom, email, current_password, global)
 * @var string|null $success                message after a successful update
 */
$title = 'Modifier mon profil';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mon profil' => 'profile', 'Modifier' => null];
include __DIR__ . '/partials/breadcrumb.php';

$errors = $errors ?? [];
?>
<div class="card">
    <h1>Modifier mon profil</h1>

    <?php if (!empty($success)): ?>
        <p class="alert success" role="status"><span aria-hidden="true">✔</span> <strong>Succès :</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url) ?>profile/edit" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <div class="field">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required maxlength="100" autocomplete="name"
                   value="<?= htmlspecialchars($user['nom']) ?>">
            <?php if (isset($errors['nom'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['nom']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required autocomplete="email"
                   value="<?= htmlspecialchars($user['email']) ?>">
            <?php if (isset($errors['email'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['email']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="current_password">Mot de passe actuel</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password">
            <p class="hint">Obligatoire seulement si vous changez votre e-mail.</p>
            <?php if (isset($errors['current_password'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['current_password']) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Enregistrer</button>
    </form>

    <p class="muted"><a href="<?= htmlspecialchars($base_url) ?>profile">← Retour au profil</a></p>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
