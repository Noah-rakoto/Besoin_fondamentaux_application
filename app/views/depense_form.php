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
 * @var string $retour  état de la liste (filtres, tri, page) en query string
 */
$estCreation = $depense === null;
$title = $estCreation ? 'Ajouter une dépense' : 'Modifier une dépense';
$retour = $retour ?? '';
// Chemin de la liste avec ses filtres, relatif à $base_url
$cheminListe = 'depense' . ($retour !== '' ? '?' . $retour : '');
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mes dépenses' => $cheminListe, ($estCreation ? 'Ajouter' : 'Modifier') => null];
include __DIR__ . '/partials/breadcrumb.php';

$errors = $errors ?? [];
$old    = $old ?? [];
$action = $depense === null ? 'depense/add' : 'depense/' . (int) $depense['id_depense'] . '/edit';

$fieldError = static function (string $champ) use ($errors): string {
    if (!isset($errors[$champ])) {
        return '';
    }
    return '<p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> '
        . htmlspecialchars($errors[$champ]) . '</p>';
};
?>
<div class="card">
    <p><a href="<?= htmlspecialchars($base_url . $cheminListe) ?>">← Retour à la liste</a></p>

    <?php if ($depense === null): ?>
        <h1>Ajouter une dépense</h1>
    <?php else: ?>
        <h1>Modifier « <?= htmlspecialchars($depense['label']) ?> »</h1>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url . $action) ?>" novalidate>
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <input type="hidden" name="retour" value="<?= htmlspecialchars($retour) ?>">

        <div class="field">
            <label for="label">Libellé</label>
            <input type="text" id="label" name="label" required maxlength="255"
                   value="<?= htmlspecialchars((string) ($old['label'] ?? '')) ?>">
            <?= $fieldError('label') ?>
        </div>

        <div class="field">
            <label for="amount">Montant</label>
            <input type="number" id="amount" name="amount" required min="0" step="0.01"
                   value="<?= htmlspecialchars((string) ($old['amount'] ?? '')) ?>">
            <?= $fieldError('amount') ?>
        </div>

        <div class="field">
            <label for="date_depense">Date</label>
            <input type="date" id="date_depense" name="date_depense" required
                   value="<?= htmlspecialchars((string) ($old['date_depense'] ?? '')) ?>">
            <?= $fieldError('date_depense') ?>
        </div>

        <div class="field">
            <label for="id_category">Catégorie</label>
            <select id="id_category" name="id_category" required>
                <option value="">— Choisir —</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id_category'] ?>"
                        <?= (int) $cat['id_category'] === (int) ($old['id_category'] ?? 0) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $fieldError('id_category') ?>
        </div>

        <button type="submit">Enregistrer</button>
        <a href="<?= htmlspecialchars($base_url . $cheminListe) ?>">Annuler</a>
    </form>

    <?php if ($depense !== null): ?>
        <form method="post" action="<?= htmlspecialchars($base_url) ?>depense/<?= (int) $depense['id_depense'] ?>/delete"
        data-confirm="Supprimer la depense « <?= htmlspecialchars($depense['label']) ?> » ?">
            <?php include __DIR__ . '/partials/csrf.php'; ?>
            <input type="hidden" name="retour" value="<?= htmlspecialchars($retour) ?>">
            <button type="submit">Supprimer cette dépense</button>
        </form>
    <?php endif; ?>
</div>
<script nonce="<?= htmlspecialchars($csp_nonce) ?>">
    // Chaque formulaire qui a data-confirm demande une confirmation avant d'être envoyé
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault(); // "Annuler" → on n'envoie pas le formulaire
            }
        });
    });
</script>
<?php include __DIR__ . '/partials/footer.php'; ?>
