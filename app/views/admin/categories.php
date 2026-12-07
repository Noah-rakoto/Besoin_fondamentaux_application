<?php
/**
 * Admin: create a category.
 *
 * @var string $base_url
 * @var array<string, string>|null $errors  messages by field (name, description, global)
 * @var array<string, string>|null $old     values typed before the error
 * @var string|null $success                message after a successful creation
 */
$title = 'Ajouter une catégorie';
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/sidebar.php';
$breadcrumb = ['Administration' => null, 'Catégories' => 'admin/categories/list', 'Ajouter' => null];
include __DIR__ . '/../partials/breadcrumb.php';

$errors = $errors ?? [];
$old    = $old ?? [];
?>
<div class="card">
    <h1>Ajouter une catégorie</h1>

    <?php if (!empty($success)): ?>
        <p class="alert success" role="status"><span aria-hidden="true">✔</span> <strong>Succès :</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base_url) ?>admin/categories" novalidate>
        <?php include __DIR__ . '/../partials/csrf.php'; ?>
        <div class="field">
            <label for="name">Nom</label>
            <input type="text" id="name" name="name" required maxlength="100"
                   value="<?= htmlspecialchars($old['name'] ?? '') ?>">
            <?php if (isset($errors['name'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['name']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="description">Description <span class="muted">(facultatif)</span></label>
            <input type="text" id="description" name="description" maxlength="255"
                   value="<?= htmlspecialchars($old['description'] ?? '') ?>">
            <?php if (isset($errors['description'])): ?>
                <p class="error"><span aria-hidden="true">⚠</span> <span class="sr-only">Erreur :</span> <?= htmlspecialchars($errors['description']) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Ajouter</button>
    </form>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
