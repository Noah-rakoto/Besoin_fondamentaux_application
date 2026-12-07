<?php
/**
 * Barres horizontales classées (plus grand d'abord), une seule série, montant au bout de chaque barre.
 *   <?php $graphe = ['id' => 'categories', 'lignes' => [['nom' => 'Alimentation', 'total' => 80000.0, 'detail' => '42 % du total'], …]];
 *         include __DIR__ . '/partials/graphe_barres.php'; ?>
 *
 * Les largeurs passent par un <style nonce> généré : la CSP interdit les attributs style="".
 * Info-bulle au survol et au clavier : public/assets/graphes.js. Styles : .graphe-barres dans app.css.
 *
 * @var string $csp_nonce
 * @var array{id: string, lignes: list<array{nom: string, total: float, detail: string}>} $graphe
 */

use App\Utils\Graphe;

$gId = preg_replace('/[^a-z0-9-]/', '', $graphe['id']);
$lignes = $graphe['lignes'];
$valeurs = array_column($lignes, 'total');
$valeurMax = $valeurs === [] ? 0.0 : max($valeurs);
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
<?php foreach ($lignes as $i => $ligne): ?>
    #<?= $gId ?>-<?= $i ?> { width: <?= round(Graphe::pourcentage($ligne['total'], $valeurMax), 3) ?>%; }
<?php endforeach; ?>
</style>
<ol class="graphe-barres" id="<?= $gId ?>">
    <?php foreach ($lignes as $i => $ligne): ?>
        <li class="graphe-barres__ligne" tabindex="0"
            data-info-valeur="<?= htmlspecialchars(Graphe::montant($ligne['total'])) ?>"
            data-info-libelle="<?= htmlspecialchars($ligne['nom'] . ' · ' . $ligne['detail']) ?>"
            aria-label="<?= htmlspecialchars($ligne['nom'] . ' : ' . Graphe::montant($ligne['total']) . ', ' . $ligne['detail']) ?>">
            <span class="graphe-barres__nom" aria-hidden="true"><?= htmlspecialchars($ligne['nom']) ?></span>
            <span class="graphe-barres__piste" aria-hidden="true">
                <span class="graphe-barres__barre" id="<?= $gId ?>-<?= $i ?>"></span>
                <span class="graphe-barres__valeur"><?= htmlspecialchars(Graphe::compact($ligne['total'])) ?></span>
            </span>
        </li>
    <?php endforeach; ?>
</ol>
