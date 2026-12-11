<?php
/**
 * Resend verification email form.
 *
 * @var string $base_url
 */
$title = 'Renvoyer l\'e-mail de vérification';
$pageClass = 'page--etroite';
include __DIR__ . '/partials/header.php';
?>
<h1 class="page__titre">Renvoyer l'e-mail de vérification</h1>

<p>Entrez votre adresse e-mail pour recevoir un nouveau lien de vérification.</p>

<form class="formulaire" method="post" action="<?= htmlspecialchars($base_url) ?>email/resend" novalidate>
    <?php include __DIR__ . '/partials/csrf.php'; ?>
    
    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="email">E-mail</label>
        <input class="champ" type="email" id="email" name="email" required autocomplete="email" autofocus>
    </div>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">Renvoyer l'e-mail</button>
        <div class="formulaire__liens">
            <span><a href="<?= htmlspecialchars($base_url) ?>login">← Retour à la connexion</a></span>
        </div>
    </div>
</form>
<?php include __DIR__ . '/partials/footer.php'; ?>
