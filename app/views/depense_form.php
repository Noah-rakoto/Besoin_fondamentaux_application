<?php
/**
 * Ajouter ou modifier une dépense (même vue).
 *
 * @var string $base_url
 * @var array{id_depense: int, id_category: int, category: string, amount: float, label: string, date_depense: string}|null $depense  null = création
 * @var array<string, mixed> $old     valeurs affichées (base ou saisie avant l'erreur)
 * @var array<string, string> $errors messages par champ (id_category, amount, label, date_depense, global)
 * @var array<int, array{id_category: int, name: string}> $categories
 * @var string $csp_nonce
 * @var \App\Utils\Traduction $trad
 * @var string $cle_envoi  identifiant de ce formulaire d'ajout (évite les doublons)
 * @var string $retour  état de la liste (filtres, tri, page) en query string
 */
$estCreation = $depense === null;
$title = $estCreation ? $trad->t('depense.ajouter') : $trad->t('formulaire.modifier_titre');
$retour = $retour ?? '';
// Chemin de la liste avec ses filtres, relatif à $base_url
$cheminListe = 'depense' . ($retour !== '' ? '?' . $retour : '');
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = [$trad->t('menu.depenses') => $cheminListe, $trad->t($estCreation ? 'formulaire.ajouter' : 'depense.modifier') => null];
include __DIR__ . '/partials/breadcrumb.php';

$errors = $errors ?? [];
$old    = $old ?? [];
$action = $depense === null ? 'depense/add' : 'depense/' . (int) $depense['id_depense'] . '/edit';

$fieldError = static function (string $champ) use ($errors, $trad): string {
    if (!isset($errors[$champ])) {
        return '';
    }
    return '<p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">' . htmlspecialchars($trad->t('message.erreur')) . '</span> '
        . htmlspecialchars($errors[$champ]) . '</p>';
};
?>
<div class="card">
    <p><a href="<?= htmlspecialchars($base_url . $cheminListe) ?>">← <?= htmlspecialchars($trad->t('formulaire.retour')) ?></a></p>

    <?php if ($depense === null): ?>
        <h1><?= htmlspecialchars($trad->t('depense.ajouter')) ?></h1>
    <?php else: ?>
        <h1><?= htmlspecialchars($trad->t('formulaire.modifier_nom', [':label' => $depense['label']])) ?></h1>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong><?= htmlspecialchars($trad->t('message.erreur')) ?></strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url . $action) ?>" novalidate data-envoi-reseau>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <input type="hidden" name="retour" value="<?= htmlspecialchars($retour) ?>">
        <?php if ($estCreation): ?>
            <input type="hidden" name="cle_envoi" value="<?= htmlspecialchars($cle_envoi) ?>" autocomplete="off">
        <?php endif; ?>

        <div class="field">
            <label for="label"><?= htmlspecialchars($trad->t('depense.label')) ?></label>
            <input type="text" id="label" name="label" required maxlength="255"
                   value="<?= htmlspecialchars((string) ($old['label'] ?? '')) ?>">
            <?= $fieldError('label') ?>
        </div>

        <div class="field">
            <label for="amount"><?= htmlspecialchars($trad->t('depense.montant')) ?></label>
            <input type="number" id="amount" name="amount" required min="0" step="0.01"
                   value="<?= htmlspecialchars((string) ($old['amount'] ?? '')) ?>">
            <?= $fieldError('amount') ?>
        </div>

        <div class="field">
            <label for="date_depense"><?= htmlspecialchars($trad->t('depense.date')) ?></label>
            <input type="date" id="date_depense" name="date_depense" required
                   value="<?= htmlspecialchars((string) ($old['date_depense'] ?? '')) ?>">
            <?= $fieldError('date_depense') ?>
        </div>

        <div class="field">
            <label for="id_category"><?= htmlspecialchars($trad->t('depense.categorie')) ?></label>
            <select id="id_category" name="id_category" required>
                <option value=""><?= htmlspecialchars($trad->t('formulaire.choisir')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id_category'] ?>"
                        <?= (int) $cat['id_category'] === (int) ($old['id_category'] ?? 0) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $fieldError('id_category') ?>
        </div>

        <button type="submit"><?= htmlspecialchars($trad->t('formulaire.enregistrer')) ?></button>
        <a href="<?= htmlspecialchars($base_url . $cheminListe) ?>"><?= htmlspecialchars($trad->t('formulaire.annuler')) ?></a>

        <div class="message message--erreur" role="alert" data-echec hidden>
            <span aria-hidden="true">⚠</span>
            <div class="message__texte">
                <p data-echec-type="reseau" hidden><?= htmlspecialchars($trad->t('connexion.echec_reseau')) ?></p>
                <p data-echec-type="serveur" hidden><?= htmlspecialchars($trad->t('connexion.echec_serveur')) ?></p>
                <button type="submit"><?= htmlspecialchars($trad->t('connexion.reessayer')) ?></button>
            </div>
        </div>
    </form>

    <?php if ($depense !== null): ?>
        <form method="post" action="<?= htmlspecialchars($base_url) ?>depense/<?= (int) $depense['id_depense'] ?>/delete"
        data-confirm="<?= htmlspecialchars($trad->t('formulaire.confirmer_suppression', [':label' => $depense['label']])) ?>">
            <?php include __DIR__ . '/partials/csrf.php'; ?>
            <input type="hidden" name="retour" value="<?= htmlspecialchars($retour) ?>">
            <button type="submit"><?= htmlspecialchars($trad->t('formulaire.supprimer')) ?></button>
        </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
