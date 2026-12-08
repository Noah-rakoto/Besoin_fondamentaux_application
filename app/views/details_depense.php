<?php
/**
 * Profile of the logged-in user.
 *
 * @var array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string} $depense
 * @var string $base_url
 * @var string $csp_nonce
 */
$title = 'Details ';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mes dépenses' => $base_url . 'depense', 'Détails' => null];
include __DIR__ . '/partials/breadcrumb.php';
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
    .profile-info { display: grid; grid-template-columns: 120px 1fr; gap: 0.6rem 1rem; margin: 1.5rem 0; }
    .profile-info dt { color: var(--muted); }
    .profile-info dd { margin: 0; font-weight: 600; }
    .profile-actions { display: flex; gap: 0.75rem; flex-wrap: wrap; }
    .btn {
        display: inline-block;
        padding: 0.6rem 1.2rem;
        border-radius: 6px;
        background: var(--accent);
        color: #fff;
        font-weight: 600;
    }
    .btn:hover { text-decoration: none; filter: brightness(1.1); }
    .btn-secondary { background: transparent; border: 1px solid var(--border); color: var(--text); }
</style>

<div class="card">
    <h1>Détails de la dépense</h1>

    <dl class="profile-info">
        <dt>Libellé</dt>
        <dd><?= htmlspecialchars($depense['label']) ?></dd>

        <dt>Montant</dt>
        <dd><?= number_format((float) $depense['amount'], 2, ',', ' ') ?></dd>

        <dt>Catégorie</dt>
        <dd><?= htmlspecialchars($depense['category']) ?></dd>

        <dt>Date</dt>
        <dd><?= htmlspecialchars($depense['date_depense']) ?></dd>
    </dl>

    <div class="profile-actions">
        <a class="btn" href="<?= htmlspecialchars($base_url . 'depense/' . (int) $depense['id_depense'] . '/edit') ?>">Modifier</a>
        <a class="btn btn-secondary" href="<?= htmlspecialchars($base_url) ?>depense">Retour à la liste</a>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
