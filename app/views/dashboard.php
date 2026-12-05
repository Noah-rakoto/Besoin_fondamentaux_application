<?php
/**
 * Admin dashboard.
 *
 * @var array{id_user: int, nom: string, role: string} $user
 */
$title = 'Dashboard';
include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
?>

<div class="card">
    <h1>Bonjour <?= htmlspecialchars($user['nom']) ?></h1>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
