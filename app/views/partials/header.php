<?php
/**
 * Page header. Include at the top of every page:
 *   <?php $title = 'My page'; include __DIR__ . '/partials/header.php'; ?>
 *
 * @var string $csp_nonce
 * @var string $base_url
 * @var string|null $title
 * @var string|null $pageClass  classe en plus sur <main> (ex. 'page--etroite')
 * @var \App\Utils\Flash $flash
 */
$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Suivi de dépenses') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url) ?>assets/lightqi/lightqi.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url) ?>assets/app.css">
    <script type="module" nonce="<?= htmlspecialchars($csp_nonce) ?>" src="<?= htmlspecialchars($base_url) ?>assets/lightqi/lightqi.js"></script>
</head>
<body>
    <header class="entete">
        <a class="entete__logo" href="<?= htmlspecialchars($base_url) ?>">Suivi de dépenses</a>
        <nav class="entete__nav" aria-label="Menu principal">
            <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>">Accueil</a>
            <?php if ($currentUser !== null && ($currentUser['role'] ?? null) === 'admin'): ?>
                <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>dashboard">Tableau de bord</a>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <span class="entete__utilisateur capitales"><?= htmlspecialchars((string) ($currentUser['nom'] ?? '')) ?></span>
                <form class="entete__form" method="post" action="<?= htmlspecialchars($base_url) ?>logout">
                    <?php include __DIR__ . '/csrf.php'; ?>
                    <button class="entete__lien" type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>login">Connexion</a>
                <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>register">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="page<?= isset($pageClass) ? ' ' . htmlspecialchars($pageClass) : '' ?>">
<?php foreach ($flash->consume() as $f): ?>
    <?php $isSuccess = $f['type'] === 'success'; ?>
    <div class="message <?= $isSuccess ? 'message--succes' : 'message--erreur' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>">
        <span aria-hidden="true"><?= $isSuccess ? '✓' : '✕' ?></span>
        <p class="message__texte"><strong><?= $isSuccess ? 'Succès :' : 'Erreur :' ?></strong> <?= htmlspecialchars($f['message']) ?></p>
        <button class="message__fermer" type="button" aria-label="Fermer le message">×</button>
    </div>
<?php endforeach; ?>
