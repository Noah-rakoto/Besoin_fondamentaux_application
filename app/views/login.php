<?php
/**
 * Login form.
 *
 * @var string $base_url
 * @var string|null $error       generic message (bad credentials / server error)
 * @var string|null $resendUrl   verification email resend URL, when applicable
 * @var array<string, string> $old  values typed before the error (never the password)
 * @var bool|null $registered    true right after a successful sign-up
 */
$title = 'Connexion';
$pageClass = 'page--etroite';
include __DIR__ . '/partials/header.php';
?>
<h1 class="page__titre">Connexion</h1>

<?php if (!empty($registered)): ?>
    <div class="message message--succes" role="status">
        <span aria-hidden="true">✓</span>
        <p class="message__texte"><strong>Succès :</strong> Compte créé, vous pouvez vous connecter.</p>
        <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
    </div>
<?php endif; ?>

<?php if (($reset ?? false)): ?>
    <div class="message message--succes" role="status">
        <span aria-hidden="true">✓</span>
        <p class="message__texte"><strong>Succès :</strong> Mot de passe réinitialisé, vous pouvez vous connecter.</p>
        <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">✕</span>
        <p class="message__texte"><strong>Erreur :</strong> <?= htmlspecialchars($error) ?><?php if (!empty($resendUrl)): ?> <a href="<?= htmlspecialchars($resendUrl) ?>">Renvoyer l'e-mail</a><?php endif; ?></p>
        <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
    </div>
<?php endif; ?>

<form class="formulaire" method="post" action="<?= htmlspecialchars($base_url) ?>login" novalidate>
    <?php include __DIR__ . '/partials/csrf.php'; ?>
    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="email">E-mail</label>
        <input class="champ" type="email" id="email" name="email" required autocomplete="email" autofocus
               value="<?= htmlspecialchars($old['email'] ?? '') ?>">
    </div>

    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="password">Mot de passe</label>
        <input class="champ" type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">Se connecter</button>
        <div class="formulaire__liens">
            <span>Pas encore de compte ? <a href="<?= htmlspecialchars($base_url) ?>register">Créer un compte</a></span>
            <span><a href="<?= htmlspecialchars($base_url) ?>forgot">Mot de passe oublié ?</a></span>
        </div>
    </div>
</form>
<?php include __DIR__ . '/partials/footer.php'; ?>
