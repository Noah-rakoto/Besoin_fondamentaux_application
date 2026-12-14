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
 * @var \App\Utils\Traduction $trad
 */
$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($trad->langue()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? $trad->t('app.nom')) ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url) ?>assets/lightqi/lightqi.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($base_url) ?>assets/app.css">
    <script type="module" nonce="<?= htmlspecialchars($csp_nonce) ?>" src="<?= htmlspecialchars($base_url) ?>assets/lightqi/lightqi.js"></script>
    <script type="module" nonce="<?= htmlspecialchars($csp_nonce) ?>" src="<?= htmlspecialchars($base_url) ?>assets/connexion.js"></script>
</head>
<body>
    <header class="entete">
        <a class="entete__logo" href="<?= htmlspecialchars($base_url) ?>"><?= htmlspecialchars($trad->t('app.nom')) ?></a>
        <nav class="entete__nav" aria-label="<?= htmlspecialchars($trad->t('entete.menu')) ?>">
            <?php if ($currentUser !== null && ($currentUser['role'] ?? null) === 'admin'): ?>
                <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>dashboard"><?= htmlspecialchars($trad->t('menu.tableau_de_bord')) ?></a>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <span class="entete__utilisateur capitales"><?= htmlspecialchars((string) ($currentUser['nom'] ?? '')) ?></span>
                <form class="entete__form" method="post" action="<?= htmlspecialchars($base_url) ?>logout">
                    <?php include __DIR__ . '/csrf.php'; ?>
                    <button class="entete__lien" type="submit"><?= htmlspecialchars($trad->t('entete.deconnexion')) ?></button>
                </form>
            <?php else: ?>
                <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>login"><?= htmlspecialchars($trad->t('entete.connexion')) ?></a>
                <a class="entete__lien" href="<?= htmlspecialchars($base_url) ?>register"><?= htmlspecialchars($trad->t('entete.inscription')) ?></a>
            <?php endif; ?>
        </nav>
    </header>
    <main class="page<?= isset($pageClass) ? ' ' . htmlspecialchars($pageClass) : '' ?>">
    <div class="message message--erreur" id="bandeau-hors-ligne" role="alert" hidden>
        <span aria-hidden="true">⚠</span>
        <p class="message__texte"><?= htmlspecialchars($trad->t('connexion.hors_ligne')) ?></p>
    </div>
<?php foreach ($flash->consume() as $f): ?>
    <?php $isSuccess = $f['type'] === 'success'; ?>
    <div class="message <?= $isSuccess ? 'message--succes' : 'message--erreur' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>">
        <span aria-hidden="true"><?= $isSuccess ? '✓' : '✕' ?></span>
        <p class="message__texte"><strong><?= htmlspecialchars($trad->t($isSuccess ? 'message.succes' : 'message.erreur')) ?></strong> <?= htmlspecialchars($f['message']) ?></p>
        <button class="message__fermer" type="button" aria-label="<?= htmlspecialchars($trad->t('message.fermer')) ?>">×</button>
    </div>
<?php endforeach; ?>
