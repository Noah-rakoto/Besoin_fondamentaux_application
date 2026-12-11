-- Migration : Table audit_log pour le journal des actions sensibles
-- Date : 2026-12-11

CREATE TABLE IF NOT EXISTS audit_log (
    id_log INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER DEFAULT NULL,                    -- NULL si action anonyme (tentative de connexion échouée)
    action TEXT NOT NULL,                            -- 'LOGIN_FAILED', 'LOGIN_SUCCESS', 'LOGOUT', 'DELETE_SOFT', 'DELETE_HARD', 'RESTORE', 'ROLE_CHANGE', etc.
    target TEXT DEFAULT NULL,                        -- Cible de l'action : 'user:5', 'depense:42', 'category:3', etc.
    ip_address TEXT DEFAULT NULL,                    -- Adresse IP de l'utilisateur
    created_at TEXT NOT NULL,                        -- Date et heure de l'action
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE SET NULL
);

-- Index pour améliorer les performances des recherches
CREATE INDEX IF NOT EXISTS idx_audit_log_user ON audit_log(user_id, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_created ON audit_log(created_at);
