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
        top: var(--hauteur-entete);
        left: 0;
        bottom: 0;
        width: 220px;
        padding: 1.25rem 0.75rem;
        background: var(--panel);
        border-right: 1px solid var(--border);
        overflow-y: auto;
    }
    .sidebar nav {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    /* Links */
    .sidebar nav a {
        display: block;
        padding: 0.6rem 0.9rem;
        border-radius: 8px;
        border-left: 3px solid transparent;
        color: var(--text);
        font-size: 0.95rem;
        transition: background 0.15s, border-color 0.15s;
    }
    .sidebar nav a:hover {
        background: rgba(184, 155, 94, 0.1);
        border-left-color: var(--accent);
        color: var(--text);
        text-decoration: none;
    }
    .sidebar nav a:focus-visible {
        outline: 2px solid var(--accent);
        outline-offset: 2px;
    }
    /* Section title */
    .sidebar-title {
        margin: 1rem 0.9rem 0.4rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--muted);
    }
</style>

<aside class="sidebar">
    <nav>
        <a href="<?= htmlspecialchars($base_url) ?>">Accueil</a>
        <a href="<?= htmlspecialchars($base_url) ?>profile">Profile</a>
        <a href="<?= htmlspecialchars($base_url)?>depense">Dépenses</a>
        <a href="<?= htmlspecialchars($base_url) ?>corbeille">Corbeille</a>

        <?php if (($role ?? null) === 'admin'): ?>
            <p class="sidebar-title">Administration</p>
            <a href="<?= htmlspecialchars($base_url) ?>dashboard">Dashboard</a>
            <a href="<?= htmlspecialchars($base_url) ?>admin/categories">ajout categories</a>
            <a href="<?= htmlspecialchars($base_url) ?>admin/users">Liste users</a>
            <a href="<?= htmlspecialchars($base_url) ?>admin/categories/list">Liste categories</a>
        <?php endif; ?>
    </nav>
</aside>
