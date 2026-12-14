<?php

/**
 * Corbeille : dépenses supprimées de l'utilisateur connecté, ou de tous pour l'admin.
 * @var string $base_url
 * @var string $csp_nonce
 * @var array{id_user: int, nom: string, role: string} $user
 * @var array<int, array{id_depense: int, id_user: int, user_nom: string, id_category: int, category: string, amount: float, label: string, date_depense: string, deleted_at: string}> $depenses
 */
$title = 'Corbeille';
$pageClass = 'page--large';
$estAdmin = $user['role'] === 'admin';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mes dépenses' => 'depense', 'Corbeille' => null];
include __DIR__ . '/partials/breadcrumb.php';

/** Format an amount as "1 234,50". */
$formatAmount = static function (float $amount): string {
    return number_format($amount, 2, ',', ' ');
};

/** "2026-12-07" → "07/12/2026", "2026-12-07 14:30:00" → "07/12/2026 14:30". */
$formatDate = static function (string $value, string $format): string {
    $time = strtotime($value);
    return $time !== false ? date($format, $time) : $value;
};
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .list-header h1 {
        margin: 0;
    }

    .summary {
        margin: 0.75rem 0 0;
        color: var(--muted);
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .table th,
    .table td {
        padding: 0.65rem 0.75rem;
        text-align: left;
        border-bottom: 1px solid var(--border);
    }

    .table th {
        color: var(--muted);
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .table tbody tr:hover {
        background: rgba(61, 139, 253, 0.06);
    }

    .table .num {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .badge {
        display: inline-block;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        border: 1px solid var(--border);
        font-size: 0.85rem;
        color: var(--muted);
    }

    .actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .actions form {
        margin: 0;
    }

    .btn-danger {
        background: #c0392b;
    }

    .empty {
        text-align: center;
        padding: 2rem 1rem;
    }
</style>

<div class="card">
    <div class="list-header">
        <h1>Corbeille</h1>
        <a href="<?= htmlspecialchars($base_url) ?>depense">← Retour à mes dépenses</a>
    </div>

    <?php if ($depenses === []): ?>
        <div class="empty">
            <p class="muted">La corbeille est vide.</p>
        </div>
    <?php else: ?>
        <p class="summary"><?= count($depenses) ?> dépense(s) dans la corbeille.</p>

        <table class="table">
            <thead>
                <tr>
                    <?php if ($estAdmin): ?>
                        <th>Utilisateur</th>
                    <?php endif; ?>
                    <th>Date</th>
                    <th>Libellé</th>
                    <th>Catégorie</th>
                    <th class="num">Montant</th>
                    <th>Supprimée le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($depenses as $d): ?>
                    <?php $id = (int) $d['id_depense']; ?>
                    <tr>
                        <?php if ($estAdmin): ?>
                            <td><?= htmlspecialchars($d['user_nom']) ?></td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars($formatDate($d['date_depense'], 'd/m/Y')) ?></td>
                        <td><?= htmlspecialchars($d['label']) ?></td>
                        <td><span class="badge"><?= htmlspecialchars($d['category']) ?></span></td>
                        <td class="num"><?= $formatAmount((float) $d['amount']) ?></td>
                        <td><?= htmlspecialchars($formatDate($d['deleted_at'], 'd/m/Y H:i')) ?></td>
                        <td>
                            <div class="actions">
                                <?php // Restaurer : le propriétaire seulement ?>
                                <?php if ((int) $d['id_user'] === (int) $user['id_user']): ?>
                                    <form method="post" action="<?= htmlspecialchars($base_url) ?>corbeille/<?= $id ?>/restore">
                                        <?php include __DIR__ . '/partials/csrf.php'; ?>
                                        <button type="submit">Restaurer</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($estAdmin): ?>
                                    <form method="post" action="<?= htmlspecialchars($base_url) ?>corbeille/<?= $id ?>/delete"
                                        data-confirm="Supprimer définitivement « <?= htmlspecialchars($d['label']) ?> » ? Cette action est irréversible.">
                                        <?php include __DIR__ . '/partials/csrf.php'; ?>
                                        <button type="submit" class="btn-danger">Supprimer définitivement</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
