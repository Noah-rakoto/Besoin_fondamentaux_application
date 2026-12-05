<?php
    /**
     * @var string $base_url
     * @var string $csp_nonce
     * @var string|null $role
     */
    ?>
<style nonce="<?= htmlspecialchars($csp_nonce) ?>">
    .sidebar {
        position: fixed;
        top: 61px;
        left: 0;
        bottom: 0;
        width: 200px;
        padding: 1rem;
        background: var(--panel);
        border-right: 1px solid var(--border);
    }
    .sidebar nav {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
</style>

<aside class="sidebar">
    <nav>
        <a href="<?= htmlspecialchars($base_url) ?>">Accueil</a>
        <?php if (($role ?? null) === 'admin'): ?>
            <a href="<?= htmlspecialchars($base_url) ?>dashboard">Dashboard</a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars($base_url) ?>profile">Profile</a>
    </nav>
</aside>