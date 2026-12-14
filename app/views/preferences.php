<?php
/**
 * Préférences de l'utilisateur : langue et notifications.
 *
 * @var string $base_url
 * @var \App\Utils\Traduction $trad
 * @var array{langue: string, notifications: bool} $preferences
 * @var array<string, string> $langues  code => nom de la langue
 * @var array<string, string> $errors   messages par champ (langue, global)
 */
$title = $trad->t('menu.preferences');
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = [$trad->t('menu.preferences') => null];
include __DIR__ . '/partials/breadcrumb.php';
?>
<div class="card">
    <h1><?= htmlspecialchars($trad->t('menu.preferences')) ?></h1>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong><?= htmlspecialchars($trad->t('message.erreur')) ?></strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url) ?>preferences">
        <?php include __DIR__ . '/partials/csrf.php'; ?>
        <div class="field">
            <label for="langue"><?= htmlspecialchars($trad->t('preferences.langue')) ?></label>
            <select id="langue" name="langue" required>
                <?php foreach ($langues as $code => $nom): ?>
                    <option value="<?= htmlspecialchars($code) ?>" lang="<?= htmlspecialchars($code) ?>" <?= $code === $preferences['langue'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($nom) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['langue'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only"><?= htmlspecialchars($trad->t('message.erreur')) ?></span> <?= htmlspecialchars($errors['langue']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <input type="checkbox" id="notifications" name="notifications" value="1" aria-describedby="aide-notifications"
                   <?= $preferences['notifications'] ? 'checked' : '' ?>>
            <label for="notifications"><?= htmlspecialchars($trad->t('preferences.notifications')) ?></label>
            <p class="hint" id="aide-notifications"><?= htmlspecialchars($trad->t('preferences.aide')) ?></p>
        </div>

        <button type="submit"><?= htmlspecialchars($trad->t('formulaire.enregistrer')) ?></button>
    </form>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
