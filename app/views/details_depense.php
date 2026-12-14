<?php
/**
 * Détails d'une dépense et historique de ses modifications.
 *
 * @var array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string} $depense
 * @var array<int, array{id_historique: int, user_nom: string, action: string, created_at: string, details: array<int, array{champ: string, ancienne_valeur: string|null, nouvelle_valeur: string|null}>}> $historique
 * @var string $base_url
 * @var string $csp_nonce
 */
$title = 'Details ';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mes dépenses' => 'depense', 'Détails' => null]; 
include __DIR__ . '/partials/breadcrumb.php';

$actionLabels = [
    'creation' => 'Création',
    'modification' => 'Modification',
    'suppression' => 'Suppression',
    'restauration' => 'Restauration',
];

$champLabels = [
    'category' => 'Catégorie',
    'amount' => 'Montant',
    'label' => 'Libellé',
    'date_depense' => 'Date',
];

/** "2026-12-07" → "07/12/2026", "2026-12-07 14:30:00" → "07/12/2026 14:30". */
$formatDate = static function (string $value, string $format): string {
    $time = strtotime($value);
    return $time !== false ? date($format, $time) : $value;
};

/** Valeur d'un champ de l'historique, prête à afficher (null → "—"). */
$formatValeur = static function (string $champ, ?string $valeur) use ($formatDate): string {
    if ($valeur === null) {
        return '—';
    }
    if ($champ === 'amount') {
        return number_format((float) $valeur, 2, ',', ' ');
    }
    return $champ === 'date_depense' ? $formatDate($valeur, 'd/m/Y') : $valeur;
};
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

    /* Petits écrans : le tableau défile dans la carte au lieu de déborder */
    .table-defilante { overflow-x: auto; }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .table th,
    .table td {
        padding: 0.65rem 0.75rem;
        text-align: left;
        vertical-align: top;
        border-bottom: 1px solid var(--border);
    }

    .table th {
        color: var(--muted);
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .badge {
        display: inline-block;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        border: 1px solid var(--border);
        font-size: 0.85rem;
        color: var(--muted);
    }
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

<div class="card">
    <h2>Historique</h2>

    <?php if ($historique === []): ?>
        <p class="muted">Aucun historique pour cette dépense.</p>
    <?php else: ?>
        <div class="table-defilante">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Champ</th>
                        <th>Ancienne valeur</th>
                        <th>Nouvelle valeur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historique as $h): ?>
                        <?php
                        // Une ligne par champ modifié ; suppression et restauration n'ont pas de détail
                        $details = $h['details'] !== [] ? $h['details'] : [null];
                        $nbLignes = count($details);
                        ?>
                        <?php foreach ($details as $i => $detail): ?>
                            <tr>
                                <?php if ($i === 0): ?>
                                    <td rowspan="<?= $nbLignes ?>"><?= htmlspecialchars($formatDate($h['created_at'], 'd/m/Y H:i')) ?></td>
                                    <td rowspan="<?= $nbLignes ?>"><?= htmlspecialchars($h['user_nom']) ?></td>
                                    <td rowspan="<?= $nbLignes ?>"><span class="badge"><?= htmlspecialchars($actionLabels[$h['action']] ?? $h['action']) ?></span></td>
                                <?php endif; ?>
                                <?php if ($detail === null): ?>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>—</td>
                                <?php else: ?>
                                    <td><?= htmlspecialchars($champLabels[$detail['champ']] ?? $detail['champ']) ?></td>
                                    <td><?= htmlspecialchars($formatValeur($detail['champ'], $detail['ancienne_valeur'])) ?></td>
                                    <td><?= htmlspecialchars($formatValeur($detail['champ'], $detail['nouvelle_valeur'])) ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
