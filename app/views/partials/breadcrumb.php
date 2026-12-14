<?php
/**
 * Breadcrumb (fil d'Ariane). Include it in deep pages, after the header:
 *   <?php $breadcrumb = ['Mon profil' => 'profile', 'Modifier' => null];
 *         include __DIR__ . '/partials/breadcrumb.php'; ?>
 *
 * Keys are labels, values are paths relative to $base_url (null = no link).
 * The last item is the current page.
 *
 * @var string $base_url
 * @var string $csp_nonce
 * @var \App\Utils\Traduction $trad
 * @var array<string, string|null>|null $breadcrumb
 */
$crumbs = $breadcrumb ?? [];
$lastLabel = array_key_last($crumbs);
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
    .breadcrumb ol { list-style: none; display: flex; flex-wrap: wrap; gap: 0.4rem; padding: 0; margin: 0 0 1rem; font-size: 0.9rem; }
    .breadcrumb li { color: var(--muted); }
    .breadcrumb li + li::before { content: "›"; margin-right: 0.4rem; color: var(--muted); }
    .breadcrumb [aria-current="page"] { color: var(--text); font-weight: 600; }
</style>
<nav class="breadcrumb" aria-label="<?= htmlspecialchars($trad->t('menu.fil_ariane')) ?>">
    <ol>
        <?php foreach ($crumbs as $label => $path): ?>
            <?php if ($label === $lastLabel): ?>
                <li aria-current="page"><?= htmlspecialchars((string) $label) ?></li>
            <?php elseif ($path === null): ?>
                <li><?= htmlspecialchars((string) $label) ?></li>
            <?php else: ?>
                <li><a href="<?= htmlspecialchars($base_url . $path) ?>"><?= htmlspecialchars((string) $label) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
