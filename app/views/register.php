<?php
/**
 * Sign-up form.
 *
 * @var string $base_url
 * @var array<string, string> $errors  messages by field (nom, email, password, password_confirm, global)
 * @var array<string, string> $old     values typed before the error (never the passwords)
 */
$title = 'Créer un compte';
$pageClass = 'page--etroite';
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
    return '<p class="formulaire__erreur" id="' . $field . '-error"><span aria-hidden="true">⚠</span> <span class="visuellement-cache">Erreur :</span> ' . htmlspecialchars($errors[$field]) . '</p>';
};

/**
 * Classes + aria attributes for an input: red underline and link to its error message.
 * $describedBy: ids already describing the input (ex. a hint), kept before the error.
 */
$input = function (string $field, string $describedBy = '') use ($errors): string {
    $hasError = isset($errors[$field]);
    $ids = trim($describedBy . ($hasError ? ' ' . $field . '-error' : ''));
    return ' class="champ' . ($hasError ? ' champ--erreur' : '') . '"'
        . ($hasError ? ' aria-invalid="true"' : '')
        . ($ids !== '' ? ' aria-describedby="' . $ids . '"' : '');
};
?>
<h1 class="page__titre">Créer un compte</h1>

<?php if (isset($errors['global'])): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">✕</span>
        <p class="message__texte"><strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
        <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
    </div>
<?php elseif ($errors !== []): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">✕</span>
        <p class="message__texte"><strong>Erreur :</strong> Le formulaire contient des erreurs, veuillez corriger les champs indiqués.</p>
        <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
    </div>
<?php endif; ?>

<form class="formulaire" method="post" action="<?= htmlspecialchars($base_url) ?>register" novalidate>
    <?php include __DIR__ . '/partials/csrf.php'; ?>
    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="nom">Nom</label>
        <input type="text" id="nom" name="nom" required maxlength="100" autocomplete="name"
               value="<?= htmlspecialchars($old['nom'] ?? '') ?>"<?= $input('nom') ?>>
        <?= $fieldError('nom') ?>
    </div>

    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="email">E-mail</label>
        <input type="email" id="email" name="email" required autocomplete="email"
               value="<?= htmlspecialchars($old['email'] ?? '') ?>"<?= $input('email') ?>>
        <?= $fieldError('email') ?>
    </div>

    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required minlength="8"
               autocomplete="new-password"<?= $input('password', 'password-aide') ?>>
        <p class="formulaire__aide" id="password-aide">Au moins 8 caractères.</p>
        <?= $fieldError('password') ?>
    </div>

    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="password_confirm">Confirmer le mot de passe</label>
        <input type="password" id="password_confirm" name="password_confirm" required
               autocomplete="new-password"<?= $input('password_confirm') ?>>
        <?= $fieldError('password_confirm') ?>
    </div>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">Créer mon compte</button>
        <div class="formulaire__liens">
            <span>Déjà un compte ? <a href="<?= htmlspecialchars($base_url) ?>login">Se connecter</a></span>
        </div>
    </div>
</form>
<?php include __DIR__ . '/partials/footer.php'; ?>
