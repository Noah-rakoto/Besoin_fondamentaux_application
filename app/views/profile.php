<?php
/**
 * Profile of the logged-in user.
 *
 * @var array{id_user: int, nom: string, email: string, role: string} $user
 * @var string $base_url
 * @var string $csp_nonce
 */
$title = 'Mon profil';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
$breadcrumb = ['Mon profil' => null];
include __DIR__ . '/partials/breadcrumb.php';
?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
    .profile-info { display: grid; grid-template-columns: 120px 1fr; gap: 0.6rem 1rem; margin: 1.5rem 0; }
    .profile-info dt { color: var(--muted); }
    .profile-info dd { margin: 0; font-weight: 600; }
    .profile-actions { display: flex; gap: 0.75rem; flex-wrap: wrap; }
    .btn {
        display: inline-block;
        padding: 0.6rem 1.2rem;
        border-radius: 6px;
        background: var(--accent);
        color: #fff;
        font-weight: 600;
    }
    .btn:hover { text-decoration: none; filter: brightness(1.1); }
    .btn-secondary { background: transparent; border: 1px solid var(--border); color: var(--text); }
</style>

<div class="card">
    <h1>Mon profil</h1>

    <dl class="profile-info">
        <dt>Nom</dt>
        <dd><?= htmlspecialchars($user['nom']) ?></dd>

        <dt>E-mail</dt>
        <dd><?= htmlspecialchars($user['email']) ?></dd>

        <dt>Rôle</dt>
        <dd><?= htmlspecialchars($user['role']) ?></dd>
    </dl>

    <div class="profile-actions">
        <a class="btn" href="<?= htmlspecialchars($base_url) ?>profile/edit">Modifier mes informations</a>
        <a class="btn btn-secondary" href="<?= htmlspecialchars($base_url) ?>profile/change-password">Changer de mot de passe</a>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
