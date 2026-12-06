<?php
/**
 * Page header. Include at the top of every page:
 *   <?php $title = 'My page'; include __DIR__ . '/partials/header.php'; ?>
 *
 * @var string $csp_nonce
 * @var string $base_url
 * @var string|null $title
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
    <style nonce="<?= htmlspecialchars($csp_nonce) ?>">
        :root {
            --bg: #0f1419;
            --panel: #1a2332;
            --text: #e7ecf3;
            --muted: #8b9bb4;
            --accent: #3d8bfd;
            --border: #2a3548;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            min-height: 100vh;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        header {
            border-bottom: 1px solid var(--border);
            padding: 1rem 1.5rem;
            display: flex;
            gap: 1.5rem;
            align-items: center;
            background: var(--panel);
        }
        header .brand { font-weight: 700; letter-spacing: 0.02em; }
        header nav { display: flex; gap: 1rem; font-size: 0.95rem; align-items: center; flex: 1; }
        header .user-menu { margin-left: auto; display: flex; gap: 1rem; align-items: center; }
        header .user-menu form { margin: 0; }
        header .user-menu button { padding: 0.35rem 0.8rem; font-size: 0.9rem; }
        main { max-width: 720px; margin: 2rem auto; padding: 0 1.5rem; }
        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        h1 { margin-top: 0; font-size: 1.75rem; }
        .muted { color: var(--muted); font-size: 0.9rem; }
        code {
            background: #0b1018;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-size: 0.9em;
        }
        /* Forms */
        form .field { margin-bottom: 1rem; }
        form label { display: block; margin-bottom: 0.35rem; font-weight: 600; }
        form input {
            width: 100%;
            padding: 0.6rem 0.75rem;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: #0b1018;
            color: var(--text);
            font-size: 1rem;
        }
        form input:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
        form input[aria-invalid="true"] { border-color: #f87171; }
        .hint { color: var(--muted); font-size: 0.85rem; margin: 0.3rem 0 0; }
        button {
            padding: 0.6rem 1.2rem;
            border: 0;
            border-radius: 6px;
            background: var(--accent);
            color: #fff;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { filter: brightness(1.1); }
        /* Messages: icon + text, not only color */
        .error, .success { margin: 0.35rem 0 0; font-size: 0.9rem; }
        .error { color: #f87171; }
        .success { color: #4ade80; }
        .alert {
            padding: 0.75rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            border: 1px solid currentColor;
            display: flex;
            gap: 0.4rem;
            align-items: baseline;
        }
        .alert .alert-close {
            margin-left: auto;
            padding: 0 0.4rem;
            background: transparent;
            color: inherit;
            font-size: 1.2rem;
            line-height: 1;
        }
        /* Text read by screen readers only */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
    </style>
</head>
<body>
    <header>
        <div class="brand">FlightPHP</div>
        <nav>
            <a href="<?= htmlspecialchars($base_url) ?>">Accueil</a>
            <?php if ($currentUser !== null && ($currentUser['role'] ?? null) === 'admin'): ?>
                <a href="<?= htmlspecialchars($base_url) ?>dashboard">Tableau de bord</a>
            <?php endif; ?>

            <div class="user-menu">
                <?php if ($currentUser !== null): ?>
                    <span class="muted"><?= htmlspecialchars((string) ($currentUser['nom'] ?? '')) ?></span>
                    <form method="post" action="<?= htmlspecialchars($base_url) ?>logout">
                        <?php include __DIR__ . '/csrf.php'; ?>
                        <button type="submit">Se déconnecter</button>
                    </form>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($base_url) ?>login">Connexion</a>
                    <a href="<?= htmlspecialchars($base_url) ?>register">Créer un compte</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main>
<?php foreach ($flash->consume() as $f): ?>
    <?php $isSuccess = $f['type'] === 'success'; ?>
    <p class="alert <?= $isSuccess ? 'success' : 'error' ?>" role="<?= $isSuccess ? 'status' : 'alert' ?>">
        <span aria-hidden="true"><?= $isSuccess ? '✔' : '⚠' ?></span>
        <strong><?= $isSuccess ? 'Succès :' : 'Erreur :' ?></strong>
        <?= htmlspecialchars($f['message']) ?>
    </p>
<?php endforeach; ?>