<?php
/**
 * Mot de passe oublié — saisie de l'e-mail.
 *
 * @var string $base_url
 * @var array<string, string> $old
 * @var bool   $sent    true une fois le lien envoyé
 * @var string|null $error
 */
$title = 'Mot de passe oublié';
$pageClass = 'page--etroite';
include __DIR__ . '/partials/header.php';
?>
<h1 class="page__titre">Mot de passe oublié</h1>

<?php if ($sent ?? false): ?>
    <div class="message message--succes" role="status">
        <span aria-hidden="true">✓</span>
        <p class="message__texte">
            Si cette adresse e-mail correspond à un compte, vous recevrez un lien de réinitialisation dans quelques minutes.
        </p>
    </div>
<?php else: ?>

    <?php if (!empty($error)): ?>
        <div class="message message--erreur" role="alert">
            <span aria-hidden="true">✕</span>
            <p class="message__texte"><strong>Erreur :</strong> <?= htmlspecialchars($error) ?></p>
            <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
        </div>
    <?php endif; ?>

    <form class="formulaire" method="post" action="<?= htmlspecialchars($base_url) ?>forgot" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <div class="formulaire__groupe">
            <label class="formulaire__libelle capitales" for="email">E-mail</label>
            <input class="champ" type="email" id="email" name="email" required autocomplete="email" autofocus
                   value="<?= htmlspecialchars($old['email'] ?? '') ?>">
        </div>
        <div class="formulaire__actions">
            <button class="bouton" type="submit">Envoyer le lien</button>
            <div class="formulaire__liens">
                <a href="<?= htmlspecialchars($base_url) ?>login">← Retour à la connexion</a>
            </div>
        </div>
    </form>

<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
