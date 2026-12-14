<?php
/**
 * Menu latéral des pages connectées. Inclure juste après le header.
 * Styles : .menu-lateral dans public/assets/app.css
 *
 * @var string $base_url
 * @var string|null $role
 * @var \App\Utils\Traduction $trad
 */

// Chemin courant sans le base_url : 'depense', 'admin/categories/list'…
$cheminComplet = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$cheminCourant = trim(
    str_starts_with($cheminComplet, $base_url) ? substr($cheminComplet, strlen($base_url)) : $cheminComplet,
    '/'
);

// [libellé, chemin, motif des pages où le lien est actif]
$liensMenu = [
    [$trad->t('menu.depenses'), 'depense', '#^depense(/|$)#'],
    [$trad->t('menu.corbeille'), 'corbeille', '#^corbeille(/|$)#'],
    [$trad->t('menu.profil'), 'profile', '#^profile(/|$)#'],
    [$trad->t('menu.preferences'), 'preferences', '#^preferences(/|$)#'],
];

$liensAdmin = [
    [$trad->t('menu.tableau_de_bord'), 'dashboard', '#^dashboard(/|$)#'],
    [$trad->t('menu.utilisateurs'), 'admin/users', '#^admin/users(/|$)#'],
    [$trad->t('menu.categories'), 'admin/categories/list', '#^admin/categories/(list|\d+/edit)$#'],
    [$trad->t('menu.ajouter_categorie'), 'admin/categories', '#^admin/categories$#'],
    [$trad->t('menu.journal'), 'admin/journal', '#^admin/journal(/|$)#'],
];

$lienMenu = function (array $lien) use ($base_url, $cheminCourant): string {
    [$libelle, $chemin, $motif] = $lien;
    $actif = preg_match($motif, $cheminCourant) === 1;
    return '<a class="menu-lateral__lien" href="' . htmlspecialchars($base_url . $chemin) . '"'
        . ($actif ? ' aria-current="page"' : '') . '>' . htmlspecialchars($libelle) . '</a>';
};
?>
<aside class="menu-lateral">
    <nav class="menu-lateral__nav" aria-label="<?= htmlspecialchars($trad->t('menu.aria')) ?>">
        <?php foreach ($liensMenu as $lien): ?>
            <?= $lienMenu($lien) ?>
        <?php endforeach; ?>

        <?php if (($role ?? null) === 'admin'): ?>
            <p class="menu-lateral__titre capitales"><?= htmlspecialchars($trad->t('menu.administration')) ?></p>
            <?php foreach ($liensAdmin as $lien): ?>
                <?= $lienMenu($lien) ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </nav>
</aside>
