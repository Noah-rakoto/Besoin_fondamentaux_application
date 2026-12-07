<?php
/**
 * Graphe en colonnes (évolution dans le temps), une seule série.
 *   <?php $graphe = ['id' => 'evolution', 'serie' => $evolution, 'pasEtiquette' => 5];
 *         include __DIR__ . '/partials/graphe_colonnes.php'; ?>
 *
 * Les hauteurs passent par un <style nonce> généré : la CSP interdit les attributs style="".
 * Info-bulle au survol et au clavier : public/assets/graphes.js. Styles : .graphe-colonnes dans app.css.
 *
 * @var string $csp_nonce
 * @var array{id: string, serie: list<array{cle: string, court: string, libelle: string, total: float}>, pasEtiquette?: int} $graphe
 */

use App\Utils\Graphe;

$gId = preg_replace('/[^a-z0-9-]/', '', $graphe['id']);
$serie = $graphe['serie'];
$pas = $graphe['pasEtiquette'] ?? 1;
$valeurs = array_column($serie, 'total');
$valeurMax = $valeurs === [] ? 0.0 : max($valeurs);
$echelle = Graphe::echelle($valeurMax);
// Seule la plus haute colonne porte son montant (étiquetage sélectif) ; le reste : axe, info-bulle, tableau
$indexMax = $valeurMax > 0 ? array_search($valeurMax, $valeurs, true) : false;
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
<?php foreach ($echelle['graduations'] as $i => $g): ?>
    #<?= $gId ?> .graphe-colonnes__graduation--<?= $i ?> { bottom: <?= round(Graphe::pourcentage($g, $echelle['max']), 3) ?>%; }
<?php endforeach; ?>
<?php foreach ($serie as $i => $point): ?>
    #<?= $gId ?>-<?= $i ?> { height: <?= round(Graphe::pourcentage($point['total'], $echelle['max']), 3) ?>%; }
<?php endforeach; ?>
</style>
<div class="graphe-colonnes" id="<?= $gId ?>">
    <div class="graphe-colonnes__axe" aria-hidden="true">
        <?php foreach ($echelle['graduations'] as $i => $g): ?>
            <span class="graphe-colonnes__graduation graphe-colonnes__graduation--<?= $i ?>"><span class="graphe-colonnes__texte"><?= htmlspecialchars(Graphe::compact($g)) ?></span></span>
        <?php endforeach; ?>
    </div>
    <ol class="graphe-colonnes__liste">
        <?php foreach ($serie as $i => $point): ?>
            <li class="graphe-colonnes__creneau" tabindex="0"
                data-info-valeur="<?= htmlspecialchars(Graphe::montant($point['total'])) ?>"
                data-info-libelle="<?= htmlspecialchars($point['libelle']) ?>"
                aria-label="<?= htmlspecialchars($point['libelle'] . ' : ' . Graphe::montant($point['total'])) ?>">
                <span class="graphe-colonnes__barre" id="<?= $gId ?>-<?= $i ?>">
                    <?php if ($i === $indexMax): ?>
                        <span class="graphe-colonnes__valeur" aria-hidden="true"><?= htmlspecialchars(Graphe::compact($point['total'])) ?></span>
                    <?php endif; ?>
                </span>
                <span class="graphe-colonnes__etiquette<?= ($i === 0 || ($i + 1) % $pas === 0) ? '' : ' graphe-colonnes__etiquette--cachee' ?>" aria-hidden="true"><?= htmlspecialchars($point['court']) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
