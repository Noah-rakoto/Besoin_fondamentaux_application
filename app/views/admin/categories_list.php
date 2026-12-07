<?php
/**
 * Admin: list of categories, with a delete button on each row.
 *
 * @var string $base_url
 * @var string $csp_nonce
 * @var array<int, array{id_category: int, name: string, description: string|null}>|null $categories
 * @var array<string, string>|null $errors  e.g. ['global' => 'X dépenses utilisent cette catégorie']
 * @var string|null $success                message after a deletion
 */
$title = 'Catégories';
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/sidebar.php';
$breadcrumb = ['Administration' => null, 'Catégories' => null];
include __DIR__ . '/../partials/breadcrumb.php';

$categories = $categories ?? [];
$errors = $errors ?? [];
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

    .table td.actions {
        text-align: right;
        white-space: nowrap;
    }

    .table form {
        margin: 0;
        display: inline;
    }

    .btn-edit {
        display: inline-block;
        border: 1px solid var(--accent);
        color: var(--accent);
        border-radius: 6px;
        padding: 0.35rem 0.8rem;
        font-size: 0.9rem;
        margin-right: 0.4rem;
    }

    .btn-edit:hover {
        background: var(--accent);
        color: #fff;
        text-decoration: none;
    }

    .btn-danger {
        background: transparent;
        border: 1px solid #f87171;
        color: #f87171;
        padding: 0.35rem 0.8rem;
        font-size: 0.9rem;
    }

    .btn-danger:hover {
        background: #f87171;
        color: #fff;
        filter: none;
    }
</style>

<div class="card">
    <div class="list-header">
        <h1>Catégories</h1>
        <a class="btn-link" href="<?= htmlspecialchars($base_url) ?>admin/categories">+ Ajouter une catégorie</a>
    </div>

    <?php if (!empty($success)): ?>
        <p class="alert success" role="status"><span aria-hidden="true">✔</span> <strong>Succès :</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['global'])): ?>
        <p class="alert error" role="alert"><span aria-hidden="true">⚠</span> <strong>Erreur :</strong> <?= htmlspecialchars($errors['global']) ?></p>
    <?php endif; ?>

    <?php if ($categories === []): ?>
        <p class="muted">Aucune catégorie.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['name']) ?></td>
                        <td class="muted"><?= htmlspecialchars($c['description'] ?? '—') ?></td>
                        <td class="actions">
                            <a class="btn-edit"
                                href="<?= htmlspecialchars($base_url) ?>admin/categories/<?= (int) $c['id_category'] ?>/edit">Modifier</a>
                            <form method="post"
                                action="<?= htmlspecialchars($base_url) ?>admin/categories/<?= (int) $c['id_category'] ?>/delete"
                                data-confirm="Supprimer la catégorie « <?= htmlspecialchars($c['name']) ?> » ?">
                                <?php include __DIR__ . '/../partials/csrf.php'; ?>
                                <button type="submit" class="btn-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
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
<?php include __DIR__ . '/../partials/footer.php'; ?>
