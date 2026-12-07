<?php
/**
 * Admin dashboard (tous les utilisateurs).
 *
 * @var array{id_user: int, nom: string, role: string} $user
 * @var \App\Utils\Periode $periode
 * @var array<string, string> $choixPeriode
 * @var float $total
 * @var float $totalPrecedent
 * @var int $nbdepense
 * @var list<array{categorie: string, total: float}> $repartition
 */
$title = 'Dashboard';
$breadcrumb = ['Tableau de bord' => null];
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
include __DIR__ . '/partials/breadcrumb.php';

$ecart = $total - $totalPrecedent;
$signe = $ecart >= 0 ? '+' : '−';
?>

<div class="card">
    <h1>Bonjour <?= htmlspecialchars($user['nom']) ?></h1>
    <a class="btn-link" href="<?= htmlspecialchars($base_url) ?>depense/add">+ Ajouter une dépense</a>

    <form method="get" action="">
        <label for="period">Période</label>
        <select name="period" id="period">
            <?php foreach ($choixPeriode as $code => $nom): ?>
                <option value="<?= htmlspecialchars($code) ?>" <?= $code === $periode->code ? 'selected' : '' ?>>
                    <?= htmlspecialchars($nom) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Afficher</button>
    </form>

    <p>Période affichée : <strong><?= htmlspecialchars($periode->libelle) ?></strong> (tous les utilisateurs)</p>

    <p>Total des dépenses (<?= htmlspecialchars($periode->libelle) ?>) :
        <strong><?= number_format($total, 2, ',', ' ') ?></strong></p>
    <p>Comparaison avec <?= htmlspecialchars($periode->precLibelle) ?> :
        <strong><?= number_format($totalPrecedent, 2, ',', ' ') ?></strong>
        (<?= $signe . number_format(abs($ecart), 2, ',', ' ') ?><?php if ($totalPrecedent > 0): ?>,
        <?= $signe . number_format(abs($ecart) / $totalPrecedent * 100, 1, ',', ' ') ?> %<?php endif; ?>)
    </p>
    <p>Nombre de dépenses (<?= htmlspecialchars($periode->libelle) ?>) :
        <strong><?= number_format($nbdepense, 0, ',', ' ') ?></strong></p>

    <h2>Répartition par catégorie (<?= htmlspecialchars($periode->libelle) ?>)</h2>
    <?php if ($repartition === []): ?>
        <p>Aucune dépense sur cette période.</p>
    <?php else: ?>
        <?php foreach ($repartition as $r):
            $pct = $total > 0 ? $r['total'] / $total * 100 : 0; ?>
            <div>
                <label><?= htmlspecialchars($r['categorie']) ?></label>
                <progress value="<?= $r['total'] ?>" max="<?= $total ?>"></progress>
                <?= number_format($r['total'], 2, ',', ' ') ?>
                (<?= number_format($pct, 1, ',', ' ') ?> %)
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
