<?php
/**
 * Admin dashboard (tous les utilisateurs).
 *
 * @var string $base_url
 * @var string $csp_nonce
 * @var array{id_user: int, nom: string, role: string} $user
 * @var \App\Utils\Periode $periode
 * @var array<string, string> $choixPeriode
 * @var float $total
 * @var float $totalPrecedent
 * @var int $nbdepense
 * @var list<array{categorie: string, total: float}> $repartition
 * @var list<array{cle: string, court: string, libelle: string, total: float}> $evolution
 * @var list<array{nom: string, total: float, nb: int}> $topUtilisateurs
 */

use App\Utils\Graphe;

$title = 'Tableau de bord';
$pageClass = 'page--large';
$breadcrumb = ['Tableau de bord' => null];
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
include __DIR__ . '/partials/breadcrumb.php';

$ecart = $total - $totalPrecedent;
$moyenne = $nbdepense > 0 ? $total / $nbdepense : 0.0;
$parJour = $periode->granularite === 'jour';

// Une hausse des dépenses est une mauvaise nouvelle : flèche + mot + couleur, jamais la couleur seule
if ($totalPrecedent <= 0) {
    $tendance = null;
} elseif ($ecart > 0) {
    $tendance = ['classe' => 'tuile__ecart--hausse', 'icone' => '▲', 'mot' => 'en hausse'];
} elseif ($ecart < 0) {
    $tendance = ['classe' => 'tuile__ecart--baisse', 'icone' => '▼', 'mot' => 'en baisse'];
} else {
    $tendance = ['classe' => '', 'icone' => '=', 'mot' => 'stable'];
}

$lignesCategories = [];
foreach ($repartition as $r) {
    $lignesCategories[] = [
        'nom' => $r['categorie'],
        'total' => $r['total'],
        'detail' => number_format(Graphe::pourcentage($r['total'], $total), 1, ',', ' ') . ' % du total',
    ];
}

$lignesUtilisateurs = [];
foreach ($topUtilisateurs as $u) {
    $lignesUtilisateurs[] = [
        'nom' => $u['nom'],
        'total' => $u['total'],
        'detail' => $u['nb'] . ' dépense' . ($u['nb'] > 1 ? 's' : ''),
    ];
}
?>
<div class="tableau-bord__entete">
    <div>
        <h1 class="page__titre">Tableau de bord</h1>
        <p class="tableau-bord__sous-titre capitales">Tous les utilisateurs · <?= htmlspecialchars($periode->libelle) ?></p>
    </div>
    <a class="bouton" href="<?= htmlspecialchars($base_url) ?>depense/add">+ Ajouter une dépense</a>
</div>

<form class="filtres" method="get" action="" data-auto-submit>
    <label class="filtres__libelle capitales" for="period">Période</label>
    <select class="pilule-select" name="period" id="period">
        <?php foreach ($choixPeriode as $code => $nom): ?>
            <option value="<?= htmlspecialchars($code) ?>" <?= $code === $periode->code ? 'selected' : '' ?>>
                <?= htmlspecialchars($nom) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <noscript><button class="bouton bouton--contour" type="submit">Afficher</button></noscript>
</form>

<section class="tuiles" aria-label="Chiffres clés">
    <div class="tuile tuile--principale">
        <p class="tuile__libelle">Total dépensé</p>
        <p class="tuile__valeur"><?= Graphe::montant($total) ?></p>
        <?php if ($tendance !== null): ?>
            <p class="tuile__ecart <?= $tendance['classe'] ?>">
                <span aria-hidden="true"><?= $tendance['icone'] ?></span>
                <?= $ecart >= 0 ? '+' : '−' ?><?= number_format(abs($ecart) / $totalPrecedent * 100, 1, ',', ' ') ?> %
                <span class="tuile__comparaison"><?= $tendance['mot'] ?> vs <?= htmlspecialchars($periode->precLibelle) ?></span>
            </p>
        <?php else: ?>
            <p class="tuile__ecart"><span class="tuile__comparaison">Aucune dépense en <?= htmlspecialchars($periode->precLibelle) ?> pour comparer</span></p>
        <?php endif; ?>
    </div>
    <div class="tuile">
        <p class="tuile__libelle">Période précédente</p>
        <p class="tuile__valeur"><?= Graphe::montant($totalPrecedent) ?></p>
        <p class="tuile__ecart"><span class="tuile__comparaison"><?= htmlspecialchars($periode->precLibelle) ?></span></p>
    </div>
    <div class="tuile">
        <p class="tuile__libelle">Nombre de dépenses</p>
        <p class="tuile__valeur"><?= number_format($nbdepense, 0, ',', ' ') ?></p>
    </div>
    <div class="tuile">
        <p class="tuile__libelle">Dépense moyenne</p>
        <p class="tuile__valeur"><?= Graphe::montant($moyenne) ?></p>
    </div>
</section>

<section class="graphe-carte" aria-labelledby="titre-evolution">
    <h2 class="graphe-carte__titre" id="titre-evolution">Évolution des dépenses</h2>
    <p class="graphe-carte__sous-titre"><?= $parJour ? 'Total par jour' : 'Total par mois' ?>, <?= htmlspecialchars($periode->libelle) ?></p>
    <?php if ($total <= 0): ?>
        <p class="vide">Aucune dépense sur cette période.</p>
    <?php else: ?>
        <?php $graphe = ['id' => 'evolution', 'serie' => $evolution, 'pasEtiquette' => $parJour ? 5 : 1];
        include __DIR__ . '/partials/graphe_colonnes.php'; ?>
        <details class="graphe-carte__donnees">
            <summary>Voir les données</summary>
            <table class="tableau-donnees">
                <thead><tr><th scope="col"><?= $parJour ? 'Jour' : 'Mois' ?></th><th scope="col" class="nombre">Total</th></tr></thead>
                <tbody>
                    <?php foreach ($evolution as $point): ?>
                        <tr><td><?= htmlspecialchars($point['libelle']) ?></td><td class="nombre"><?= Graphe::montant($point['total']) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    <?php endif; ?>
</section>

<div class="graphes-duo">
    <section class="graphe-carte" aria-labelledby="titre-categories">
        <h2 class="graphe-carte__titre" id="titre-categories">Répartition par catégorie</h2>
        <p class="graphe-carte__sous-titre">Total par catégorie, du plus gros au plus petit</p>
        <?php if ($lignesCategories === []): ?>
            <p class="vide">Aucune dépense sur cette période.</p>
        <?php else: ?>
            <?php $graphe = ['id' => 'categories', 'lignes' => $lignesCategories];
            include __DIR__ . '/partials/graphe_barres.php'; ?>
            <details class="graphe-carte__donnees">
                <summary>Voir les données</summary>
                <table class="tableau-donnees">
                    <thead><tr><th scope="col">Catégorie</th><th scope="col" class="nombre">Total</th><th scope="col" class="nombre">Part</th></tr></thead>
                    <tbody>
                        <?php foreach ($repartition as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['categorie']) ?></td>
                                <td class="nombre"><?= Graphe::montant($r['total']) ?></td>
                                <td class="nombre"><?= number_format(Graphe::pourcentage($r['total'], $total), 1, ',', ' ') ?> %</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    </section>

    <section class="graphe-carte" aria-labelledby="titre-utilisateurs">
        <h2 class="graphe-carte__titre" id="titre-utilisateurs">Dépenses par utilisateur</h2>
        <p class="graphe-carte__sous-titre">Les 5 utilisateurs qui ont le plus dépensé</p>
        <?php if ($lignesUtilisateurs === []): ?>
            <p class="vide">Aucune dépense sur cette période.</p>
        <?php else: ?>
            <?php $graphe = ['id' => 'utilisateurs', 'lignes' => $lignesUtilisateurs];
            include __DIR__ . '/partials/graphe_barres.php'; ?>
            <details class="graphe-carte__donnees">
                <summary>Voir les données</summary>
                <table class="tableau-donnees">
                    <thead><tr><th scope="col">Utilisateur</th><th scope="col" class="nombre">Total</th><th scope="col" class="nombre">Dépenses</th></tr></thead>
                    <tbody>
                        <?php foreach ($topUtilisateurs as $u): ?>
                            <tr>
                                <td><?= htmlspecialchars($u['nom']) ?></td>
                                <td class="nombre"><?= Graphe::montant($u['total']) ?></td>
                                <td class="nombre"><?= (int) $u['nb'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    </section>
</div>

<div class="graphe-infobulle" role="tooltip" hidden>
    <strong class="graphe-infobulle__valeur"></strong>
    <span class="graphe-infobulle__libelle"></span>
</div>
<script type="module" nonce="<?= htmlspecialchars($csp_nonce) ?>" src="<?= htmlspecialchars($base_url) ?>assets/graphes.js"></script>
<?php include __DIR__ . '/partials/footer.php'; ?>
