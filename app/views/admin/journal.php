<?php
/**
 * Admin: Journal des actions sensibles (audit log).
 *
 * @var string $csp_nonce
 * @var string $base_url
 * @var array{id_user: int, nom: string, role: string} $user
 * @var array<int, array{id_log: int, user_id: int|null, user_nom: string|null, action: string, target: string|null, ip_address: string|null, created_at: string}> $logs
 * @var int $page Page actuelle
 * @var int $nbPages Nombre total de pages
 * @var int $total Nombre total de logs
 * @var array<int, string> $actions Liste des actions distinctes
 * @var array<int, array{id_user: int, nom: string, email: string, role: string}> $users Liste des utilisateurs
 * @var string $action_filter Filtre action actuel
 * @var int|null $user_filter Filtre utilisateur actuel
 * @var string $date_debut Filtre date début
 * @var string $date_fin Filtre date fin
 */

$title = 'Journal des actions sensibles';
$pageClass = 'page--large';
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/sidebar.php';
$breadcrumb = ['Administration' => null, 'Journal' => null];
include __DIR__ . '/../partials/breadcrumb.php';

// Traduction des actions
$actionLabels = [
    'LOGIN_FAILED' => 'Connexion échouée',
    'LOGIN_SUCCESS' => 'Connexion réussie',
    'LOGOUT' => 'Déconnexion',
    'DELETE_SOFT' => 'Suppression logique',
    'DELETE_HARD' => 'Suppression définitive',
    'RESTORE' => 'Restauration',
    'ROLE_CHANGE' => 'Changement de rôle',
    'CATEGORY_DELETE' => 'Suppression de catégorie',
    'CATEGORY_CREATE' => 'Création de catégorie',
    'CATEGORY_UPDATE' => 'Modification de catégorie',
    'PASSWORD_RESET' => 'Réinitialisation du mot de passe',
    'PASSWORD_CHANGE' => 'Changement de mot de passe',
    'EMAIL_VERIFIED' => 'Vérification de l\'e-mail',
    'EMAIL_CHANGE' => 'Changement d\'e-mail',
];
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

    .badge {
        display: inline-block;
        padding: 0.2rem 0.6rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid var(--border);
        white-space: nowrap;
    }

    .badge-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-color: #28a745;
    }

    .badge-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-color: #dc3545;
    }

    .badge-warning {
        background: rgba(255, 193, 7, 0.1);
        color: #856404;
        border-color: #ffc107;
    }

    .badge-info {
        background: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
        border-color: #17a2b8;
    }

    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.5rem;
        margin-top: 2rem;
    }

    .pagination a,
    .pagination span {
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--border);
        border-radius: 6px;
        text-decoration: none;
        color: var(--text);
    }

    .pagination a:hover {
        background: rgba(61, 139, 253, 0.06);
    }

    .pagination .active {
        background: var(--accent);
        color: white;
        border-color: var(--accent);
    }
</style>

<div class="card">
    <div class="list-header">
        <h1>Journal des actions sensibles</h1>
        <p class="muted"><?= $total ?> événement(s) enregistré(s)</p>
    </div>

    <!-- Filtres -->
    <form method="get" action="<?= htmlspecialchars($base_url) ?>admin/journal">
        <label for="action">Action</label>
        <select name="action" id="action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actions as $act): ?>
                <option value="<?= htmlspecialchars($act) ?>" <?= $action_filter === $act ? 'selected' : '' ?>>
                    <?= htmlspecialchars($actionLabels[$act] ?? $act) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="user">Utilisateur</label>
        <select name="user" id="user">
            <option value="">Tous les utilisateurs</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id_user'] ?>" <?= $user_filter === (int) $u['id_user'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($u['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="date_debut">Du</label>
        <input type="date" name="date_debut" id="date_debut" value="<?= htmlspecialchars($date_debut) ?>">

        <label for="date_fin">Au</label>
        <input type="date" name="date_fin" id="date_fin" value="<?= htmlspecialchars($date_fin) ?>">

        <button type="submit">Filtrer</button>
        <a href="<?= htmlspecialchars($base_url) ?>admin/journal">Réinitialiser</a>
    </form>

    <!-- Tableau des logs -->
    <?php if ($logs === []): ?>
        <p class="muted">Aucun événement trouvé.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Date & Heure</th>
                    <th>Utilisateur</th>
                    <th>Action</th>
                    <th>Cible</th>
                    <th>Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <?php
                    // Badge selon le type d'action
                    $badgeClass = 'badge';
                    if (str_contains($log['action'], 'SUCCESS') || $log['action'] === 'RESTORE') {
                        $badgeClass .= ' badge-success';
                    } elseif (str_contains($log['action'], 'FAILED') || str_contains($log['action'], 'DELETE')) {
                        $badgeClass .= ' badge-danger';
                    } elseif (str_contains($log['action'], 'CHANGE') || str_contains($log['action'], 'UPDATE')) {
                        $badgeClass .= ' badge-warning';
                    } else {
                        $badgeClass .= ' badge-info';
                    }
                    ?>
                    <tr>
                        <td>
                            <?php
                            $timestamp = strtotime($log['created_at']);
                            echo htmlspecialchars($timestamp !== false ? date('d/m/Y H:i:s', $timestamp) : $log['created_at']);
                            ?>
                        </td>
                        <td>
                            <?php if ($log['user_nom'] !== null): ?>
                                <?= htmlspecialchars($log['user_nom']) ?>
                            <?php else: ?>
                                <span class="muted">(anonyme)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="<?= $badgeClass ?>">
                                <?= htmlspecialchars($actionLabels[$log['action']] ?? $log['action']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($log['target'] !== null): ?>
                                <?= htmlspecialchars($log['target']) ?>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="muted"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($nbPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">← Précédent</a>
                <?php endif; ?>

                <span class="active"><?= $page ?> / <?= $nbPages ?></span>

                <?php if ($page < $nbPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Suivant →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>