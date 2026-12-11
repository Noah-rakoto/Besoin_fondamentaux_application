<?php
/**
 * Réinitialisation du mot de passe — saisie du nouveau mot de passe.
 *
 * @var string $base_url
 * @var string $token    le token reçu par e-mail
 * @var bool   $expired  true si le token est invalide ou expiré
 * @var array<string, string> $errors
 */
$title = 'Réinitialiser le mot de passe';
$pageClass = 'page--etroite';
include __DIR__ . '/partials/header.php';
?>
<h1 class="page__titre">Réinitialiser le mot de passe</h1>

<?php if ($expired ?? false): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">✕</span>
        <p class="message__texte">
            Ce lien est invalide ou a expiré (validité : 30 minutes).
            <a href="<?= htmlspecialchars($base_url) ?>forgot">Faire une nouvelle demande</a>.
        </p>
    </div>
<?php else: ?>

    <?php if (isset($errors['global'])): ?>
        <div class="message message--erreur" role="alert">
            <span aria-hidden="true">✕</span>
            <p class="message__texte"><strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
        </div>
    <?php endif; ?>

    <form class="formulaire" method="post" action="<?= htmlspecialchars($base_url) ?>reset-password" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="formulaire__groupe">
            <label class="formulaire__libelle capitales" for="new_password">Nouveau mot de passe</label>
            <input class="champ" type="password" id="new_password" name="new_password"
                   required minlength="8" autocomplete="new-password" autofocus>
            <p class="formulaire__aide">Au moins 8 caractères.</p>
            <?php if (isset($errors['new_password'])): ?>
                <p class="formulaire__erreur" role="alert"><?= htmlspecialchars($errors['new_password']) ?></p>
            <?php endif; ?>
        </div>

        <div class="formulaire__groupe">
            <label class="formulaire__libelle capitales" for="new_password_confirm">Confirmer le mot de passe</label>
            <input class="champ" type="password" id="new_password_confirm" name="new_password_confirm"
                   required autocomplete="new-password">
            <?php if (isset($errors['new_password_confirm'])): ?>
                <p class="formulaire__erreur" role="alert"><?= htmlspecialchars($errors['new_password_confirm']) ?></p>
            <?php endif; ?>
        </div>

        <div class="formulaire__actions">
            <button class="bouton" type="submit">Enregistrer le nouveau mot de passe</button>
        </div>
    </form>

<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
