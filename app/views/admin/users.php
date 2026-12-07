<?php
/**
 * Admin: list of users (read only).
 *
 * @var string $csp_nonce
 * @var array<int, array{id_user: int, nom: string, email: string, role: string}> $users
 */
$title = 'Liste des utilisateurs';
$pageClass = 'page--large';
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/sidebar.php';
$breadcrumb = ['Administration' => null, 'Utilisateurs' => null];
include __DIR__ . '/../partials/breadcrumb.php';
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
    .table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
    .table th, .table td { padding: 0.65rem 0.75rem; text-align: left; border-bottom: 1px solid var(--border); }
    .table th { color: var(--muted); font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .table tbody tr:hover { background: rgba(61, 139, 253, 0.06); }
    .badge { padding: 0.15rem 0.55rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; border: 1px solid var(--border); }
    .badge-admin { color: var(--accent); border-color: var(--accent); }
</style>

<div class="card">
    <h1>Utilisateurs</h1>
    <p class="muted"><?= count($users) ?> utilisateur(s)</p>

    <?php if ($users === []): ?>
        <p>Aucun utilisateur.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>E-mail</th>
                    <th>Rôle</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['nom']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <span class="badge<?= $u['role'] === 'admin' ? ' badge-admin' : '' ?>">
                                <?= htmlspecialchars($u['role']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>
