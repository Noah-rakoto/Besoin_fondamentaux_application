<?php
/**
 * Page header. Include at the top of every page:
 *   <?php $title = 'My page'; include __DIR__ . '/partials/header.php'; ?>
 *
 * @var string $csp_nonce
 * @var string $base_url
 * @var string|null $title
 */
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
        header nav { display: flex; gap: 1rem; font-size: 0.95rem; }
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
    </style>
</head>
<body>
    <header>
        <div class="brand">FlightPHP</div>
        <nav>
            <a href="<?= htmlspecialchars($base_url) ?>">Home</a>
        </nav>
    </header>
    <main>
