<?php

/**
 * List of the logged-in user's expenses, newest first.
 * @var string $date_fin
 * @var string $date_debut
 * @var array<int, array{id_category: int, name: string}> $categories
 * @var int|null $id_category  catégorie filtrée (null = toutes)
 * @var string $recherche
 * @var string $sort
 * @var string $dir
 * @var int $nbPages
 * @var int $page
 * @var int $nbTotal  nombre de dépenses correspondant aux filtres (toutes pages)
 * @var float $total  somme des montants correspondant aux filtres (toutes pages)
 * @var string $base_url
 * @var string $retour  état de la liste (filtres, tri, page) en query string
 * @var string $csp_nonce
 * @var \App\Utils\Traduction $trad
 * @var array<int, array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string}>|null $depenses
 * @var string|null $success  message after an add / edit / delete
 * @var string|null $error    message when something went wrong
 */
$title = $trad->t('menu.depenses');
$pageClass = 'page--large';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = [$trad->t('menu.depenses') => null];
include __DIR__ . '/partials/breadcrumb.php';

$depenses = $depenses ?? [];

/** Format an amount as "1 234,50". */
$formatAmount = static function (float $amount): string {
    return number_format($amount, 2, ',', ' ');
};

// Filtres actuels, à remettre dans chaque lien pour ne pas les perdre.
// http_build_query ignore les valeurs null (pas de "categorie=" si aucune catégorie).
$filtres = [
    'recherche' => $recherche,
    'categorie' => $id_category,
    'date_debut' => $date_debut,
    'date_fin' => $date_fin,
];

// Ajouté aux liens Ajouter / Modifier pour revenir sur la même vue de la liste.
$paramRetour = $retour !== '' ? '?retour=' . urlencode($retour) : '';

$filtreActif = $recherche !== '' || $id_category !== null || $date_debut !== '' || $date_fin !== '';
$urlSansFiltre = $base_url . 'depense?' . http_build_query(['sort' => $sort, 'dir' => $dir]);

$lienTri = function (string $col, string $texte) use ($base_url, $sort, $dir, $filtres) {
    $nouveauDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $fleche = $sort === $col ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $url = $base_url . 'depense?' . http_build_query($filtres + ['sort' => $col, 'dir' => $nouveauDir, 'page' => 1]);
    return '<a href="' . htmlspecialchars($url) . '">' . htmlspecialchars($texte) . $fleche . '</a>';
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

    .btn-link {
        display: inline-block;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        background: var(--accent);
        color: #fff;
        font-weight: 600;
    }

    .btn-link:hover {
        text-decoration: none;
        filter: brightness(1.1);
    }

    .summary {
        margin: 0.75rem 0 0;
        color: var(--muted);
    }

    .summary strong {
        color: var(--text);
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

    .table tfoot td {
        font-weight: 600;
        border-bottom: none;
    }

    .badge {
        display: inline-block;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        border: 1px solid var(--border);
        font-size: 0.85rem;
        color: var(--muted);
    }

    .empty {
        text-align: center;
        padding: 2rem 1rem;
    }
</style>

<div class="card">
    <div class="list-header">
        <h1><?= htmlspecialchars($trad->t('menu.depenses')) ?></h1>
        <a class="btn-link" href="<?= htmlspecialchars($base_url . 'depense/add' . $paramRetour) ?>">+ <?= htmlspecialchars($trad->t('depense.ajouter')) ?></a>

        <form method="get" action="<?= htmlspecialchars($base_url) ?>depense" class="search">
            <input type="search" name="recherche" value="<?= htmlspecialchars($recherche) ?>"
                placeholder="<?= htmlspecialchars($trad->t('liste.rechercher')) ?>">

            <select name="categorie" aria-label="<?= htmlspecialchars($trad->t('depense.categorie')) ?>">
                <option value=""><?= htmlspecialchars($trad->t('liste.toutes_categories')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id_category'] ?>" <?= (int) $cat['id_category'] === $id_category ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="date_debut" value="<?= htmlspecialchars($date_debut) ?>">
            <input type="date" name="date_fin" value="<?= htmlspecialchars($date_fin) ?>">

            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
            <input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">

            <button type="submit"><?= htmlspecialchars($trad->t('liste.filtrer')) ?></button>

            <?php if ($filtreActif): ?>
                <a href="<?= htmlspecialchars($urlSansFiltre) ?>"><?= htmlspecialchars($trad->t('liste.effacer')) ?></a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($success)): ?>
        <p class="alert success" role="status">✔ <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p class="alert error" role="alert">⚠ <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($depenses === []): ?>
        <div class="empty">
            <?php if ($filtreActif): ?>
                <p class="muted"><?= htmlspecialchars($trad->t('liste.aucun_resultat')) ?></p>
                <a class="btn-link" href="<?= htmlspecialchars($urlSansFiltre) ?>"><?= htmlspecialchars($trad->t('liste.effacer_filtres')) ?></a>
            <?php else: ?>
                <p class="muted"><?= htmlspecialchars($trad->t('liste.vide')) ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p class="summary">
            <?= $nbTotal ?> <?= htmlspecialchars($trad->t('liste.nombre')) ?> <strong><?= $formatAmount($total) ?></strong>
        </p>

        <table class="table">
            <thead>
                <tr>
                    <th><?= $lienTri('date', $trad->t('depense.date')) ?></th>
                    <th><?= $lienTri('label', $trad->t('depense.label')) ?></th>
                    <th><?= $lienTri('category', $trad->t('depense.categorie')) ?></th>
                    <th class="num"><?= $lienTri('amount', $trad->t('depense.montant')) ?></th>
                    <th><?= htmlspecialchars($trad->t('liste.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($depenses as $d): ?>
                    <?php $time = strtotime($d['date_depense']); ?>
                    <?php $urlDetails = $base_url . 'depense/' . (int) $d['id_depense'] . '/details' . $paramRetour; ?>
                    <tr>
                        <td><?= htmlspecialchars($time !== false ? date('d/m/Y', $time) : $d['date_depense']) ?></td>
                        <td><a href="<?= htmlspecialchars($urlDetails) ?>"><?= htmlspecialchars($d['label']) ?></a></td>
                        <td><span class="badge"><?= htmlspecialchars($d['category']) ?></span></td>
                        <td class="num"><?= $formatAmount((float) $d['amount']) ?></td>
                        <td>
                            <a href="<?= htmlspecialchars($urlDetails) ?>"><?= htmlspecialchars($trad->t('depense.voir')) ?></a>
                            ·
                            <a href="<?= htmlspecialchars($base_url . 'depense/' . (int) $d['id_depense'] . '/edit' . $paramRetour) ?>"><?= htmlspecialchars($trad->t('depense.modifier')) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3"><?= htmlspecialchars($trad->t('liste.total')) ?></td>
                    <td class="num"><?= $formatAmount($total) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <?php if ($nbPages > 1): ?>
            <nav class="pagination" aria-label="<?= htmlspecialchars($trad->t('liste.pagination')) ?>">
                <?php if ($page > 1): ?>
                    <a
                        href="<?= htmlspecialchars($base_url . 'depense?' . http_build_query($filtres + ['sort' => $sort, 'dir' => $dir, 'page' => $page - 1])) ?>">
                        < <?= htmlspecialchars($trad->t('liste.precedent')) ?></a> <?php endif; ?>

                        <span><?= htmlspecialchars($trad->t('liste.page')) ?> <?= $page ?> / <?= $nbPages ?></span>

                        <?php if ($page < $nbPages): ?>
                            <a
                                href="<?= htmlspecialchars($base_url . 'depense?' . http_build_query($filtres + ['sort' => $sort, 'dir' => $dir, 'page' => $page + 1])) ?>"><?= htmlspecialchars($trad->t('liste.suivant')) ?>
                                ></a> <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>